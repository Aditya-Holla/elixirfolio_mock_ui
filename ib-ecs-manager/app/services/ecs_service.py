import boto3
import redis
import logging
import base64
import threading
import time
from datetime import datetime, timezone
from typing import List, Optional, Dict
from botocore.exceptions import ClientError

from ..config import settings
from .reverb_service import ReverbService


logger = logging.getLogger(__name__)


class ECSService:
    """Service for managing ECS Fargate tasks for IB Gateway"""

    def __init__(self):
        """Initialize ECS and Redis clients"""
        self.ecs_client = boto3.client(
            'ecs',
            region_name=settings.aws_region,
            aws_access_key_id=settings.aws_access_key_id,
            aws_secret_access_key=settings.aws_secret_access_key
        )

        self.ec2_client = boto3.client(
            'ec2',
            region_name=settings.aws_region,
            aws_access_key_id=settings.aws_access_key_id,
            aws_secret_access_key=settings.aws_secret_access_key
        )

        self.redis_client = redis.Redis(
            host=settings.redis_host,
            port=settings.redis_port,
            db=settings.redis_db,
            decode_responses=True
        )

        # ECS Configuration
        self.cluster_name = settings.ecs_cluster_name
        self.task_definition = settings.ecs_task_definition
        self.container_name = settings.ecs_container_name

        logger.info("ECSService initialized")

    def start_task(
        self,
        user_id: int,
        ib_credentials_encrypted: str,
        session_token: str,
        connection_id: str,
        reverb_config,
        tags: Dict[str, str],
        is_live: bool = True,
        periodic_sync_interval: int = 300,
    ) -> tuple[str, Optional[str], str]:
        """
        Launch a new Fargate task with IB Gateway

        Args:
            user_id: User ID
            ib_credentials_encrypted: Encrypted credentials
            session_token: Session token for WebSocket
            reverb_config: Reverb WebSocket configuration
            tags: Additional tags

        Returns:
            Tuple of (task_id, public_ip, status)
        """
        try:
            try:
               credentials_decoded = base64.b64decode(ib_credentials_encrypted).decode('utf-8')
               ib_username, ib_password = credentials_decoded.split(':', 1)
               logger.info(f"Decoded IB credentials for user: {ib_username}")
            except Exception as e:
               logger.error(f"Failed to decode IB credentials: {e}")
               raise ValueError("Invalid IB credentials format")
            logger.info(f"Launching Fargate task for user {user_id}, connection_id={repr(connection_id)}, type={type(connection_id).__name__}")

            # Prepare environment variables for container
            environment_overrides = [
                {'name': 'TWS_USERID', 'value': ib_username},
                {'name': 'TWS_PASSWORD', 'value': ib_password},
                {'name': 'USER_AUTH_ID', 'value': str(user_id)},
                {'name': 'SESSION_TOKEN', 'value': session_token},
                {'name': 'CONNECTION_ID', 'value': str(connection_id)},
                {'name': 'TRADING_MODE', 'value': 'live' if is_live else 'paper'},
                {'name': 'IDLE_TIMEOUT', 'value': str(settings.ecs_idle_timeout)},
                {'name': 'ECS_CLUSTER', 'value': self.cluster_name},
                # Reverb WebSocket configuration
                {'name': 'REVERB_APP_ID', 'value': reverb_config.app_id},
                {'name': 'REVERB_APP_KEY', 'value': reverb_config.app_key},
                {'name': 'REVERB_APP_SECRET', 'value': reverb_config.app_secret},
                {'name': 'REVERB_HOST', 'value': reverb_config.host},
                {'name': 'REVERB_PORT', 'value': reverb_config.port},
                {'name': 'REVERB_SCHEME', 'value': reverb_config.scheme},
                {'name': 'API_PREFIX_URL', 'value': settings.ib_gateway_api_prefix_url},
                {'name': 'PERIODIC_SYNC_INTERVAL', 'value': str(periodic_sync_interval)},
            ]

            # Prepare task tags
            task_tags = [
                {'key': 'Name', 'value': f'ib-gateway-user-{user_id}'},
                {'key': 'project', 'value': settings.ecs_project_tag},
                {'key': 'service', 'value': settings.ecs_service_tag},
                {'key': 'user_id', 'value': str(user_id)},
                {'key': 'connection_id', 'value': str(connection_id)},
                {'key': 'created_at', 'value': datetime.now(timezone.utc).isoformat()},
                {'key': 'managed_by', 'value': 'ib-ecs-manager'},
            ]

            # Add custom tags
            for key, value in tags.items():
                task_tags.append({'key': key, 'value': value})

            # Debug: log all env overrides being sent to ECS
            logger.info(f"Environment overrides being sent to ECS: {environment_overrides}")

            # Parse subnet IDs (comma-separated)
            subnet_ids = [s.strip() for s in settings.ecs_subnet_ids.split(',') if s.strip()]

            # Run Fargate task (use override if provided, otherwise fall back to config)
            response = self.ecs_client.run_task(
                cluster=self.cluster_name,
                taskDefinition=self.task_definition,
                launchType='FARGATE',
                networkConfiguration={
                    'awsvpcConfiguration': {
                        'subnets': subnet_ids,
                        'securityGroups': [settings.ecs_security_group_id],
                        'assignPublicIp': settings.ecs_assign_public_ip
                    }
                },
                overrides={
                    'containerOverrides': [{
                        'name': self.container_name,
                        'environment': environment_overrides
                    }]
                },
                tags=task_tags,
                enableECSManagedTags=True,
                propagateTags='TASK_DEFINITION'
            )

            if not response['tasks']:
                raise Exception("No task was created")

            task = response['tasks'][0]
            task_arn = task['taskArn']
            task_id = task_arn.split('/')[-1]

            logger.info(f"Fargate task launched: {task_id}")

            # Store in Redis
            self._store_task_info(task_id, user_id, task_tags)

            # Start background thread to broadcast provisioning status to the frontend
            reverb = ReverbService.from_config(reverb_config)
            monitor_thread = threading.Thread(
                target=self._monitor_provisioning,
                args=(task_arn, user_id, connection_id, reverb),
                daemon=True,
                name=f"monitor-{task_id}",
            )
            monitor_thread.start()

            # Get public IP (might not be available immediately)
            public_ip = self._wait_for_public_ip(task_arn)

            return task_id, public_ip, 'PENDING'

        except ClientError as e:
            logger.error(f"Failed to launch Fargate task: {e}")
            raise
        except Exception as e:
            logger.error(f"Unexpected error launching Fargate task: {e}")
            raise

    def stop_task(self, task_id: str, reason: str = "manual") -> bool:
        """
        Stop a Fargate task

        Args:
            task_id: Task ID or ARN
            reason: Reason for stopping

        Returns:
            True if successful
        """
        try:
            logger.info(f"Stopping Fargate task {task_id}, reason: {reason}")

            # If task_id is not full ARN, construct it
            if not task_id.startswith('arn:'):
                task_arn = f"arn:aws:ecs:{settings.aws_region}:*:task/{self.cluster_name}/{task_id}"
            else:
                task_arn = task_id

            self.ecs_client.stop_task(
                cluster=self.cluster_name,
                task=task_id,
                reason=reason
            )

            # Remove from Redis
            self._remove_task_info(task_id)

            logger.info(f"Fargate task {task_id} stopped successfully")
            return True

        except ClientError as e:
            logger.error(f"Failed to stop Fargate task {task_id}: {e}")
            raise
        except Exception as e:
            logger.error(f"Unexpected error stopping Fargate task: {e}")
            raise

    def list_tasks(self, user_id: Optional[int] = None) -> List[Dict]:
        """
        List running Fargate tasks

        Args:
            user_id: Optional user ID to filter

        Returns:
            List of task info dictionaries
        """
        try:
            # List running tasks
            response = self.ecs_client.list_tasks(
                cluster=self.cluster_name,
                desiredStatus='RUNNING'
            )

            if not response['taskArns']:
                return []

            # Describe tasks to get details
            tasks_response = self.ecs_client.describe_tasks(
                cluster=self.cluster_name,
                tasks=response['taskArns']
            )

            tasks_info = []
            for task in tasks_response['tasks']:
                task_info = self._parse_task_info(task)

                # Filter by user_id if provided
                if user_id and task_info.get('user_id') != user_id:
                    continue

                tasks_info.append(task_info)

            return tasks_info

        except ClientError as e:
            logger.error(f"Failed to list Fargate tasks: {e}")
            raise
        except Exception as e:
            logger.error(f"Unexpected error listing Fargate tasks: {e}")
            raise

    def cleanup_by_tags(self, tags: Dict[str, str]) -> List[str]:
        """
        Stop all tasks matching the given tags

        Args:
            tags: Dictionary of tags to match

        Returns:
            List of stopped task IDs
        """
        try:
            # Get all running tasks
            tasks = self.list_tasks()

            stopped_tasks = []

            for task in tasks:
                task_tags = task.get('tags', {})

                # Check if all specified tags match
                match = all(task_tags.get(key) == value for key, value in tags.items())

                if match:
                    task_id = task['task_id']
                    logger.warning(f"Stopping task {task_id} matching tags: {tags}")

                    try:
                        self.stop_task(task_id, reason="tag_cleanup")
                        stopped_tasks.append(task_id)
                    except Exception as e:
                        logger.error(f"Failed to stop task {task_id}: {e}")

            return stopped_tasks

        except Exception as e:
            logger.error(f"Failed to cleanup Fargate tasks: {e}")
            raise

    def check_and_terminate_expired_sessions(
        self,
        sessions: List[Dict],
        timeout_minutes: int,
    ) -> List[str]:
        """
        Check a batch of active sessions against the timeout threshold and
        stop any Fargate task whose connected_at has exceeded the limit.

        Args:
            sessions: List of dicts with keys: connection_id, instance_id, connected_at (datetime)
            timeout_minutes: Maximum allowed session duration in minutes

        Returns:
            List of instance_ids (task IDs) that were terminated
        """
        terminated = []
        cutoff = datetime.now(timezone.utc) - __import__('datetime').timedelta(minutes=timeout_minutes)

        for session in sessions:
            connected_at: datetime = session['connected_at']
            instance_id: str = session['instance_id']

            # Normalise to timezone-aware UTC for comparison
            if connected_at.tzinfo is None:
                connected_at = connected_at.replace(tzinfo=timezone.utc)

            if connected_at <= cutoff:
                logger.info(
                    f"Session timeout: instance {instance_id} connected at {connected_at} "
                    f"exceeds {timeout_minutes}m limit. Stopping task."
                )
                try:
                    self.stop_task(instance_id, reason="session_timeout")
                    terminated.append(instance_id)
                except Exception as e:
                    logger.error(f"Failed to stop task {instance_id} during session timeout check: {e}")

        return terminated

    def check_connection(self) -> bool:
        """Check if ECS connection is working"""
        try:
            self.ecs_client.list_clusters(maxResults=1)
            return True
        except Exception as e:
            logger.error(f"ECS connection check failed: {e}")
            return False

    # Private helper methods

    def _wait_for_public_ip(self, task_arn: str, max_wait: int = 30) -> Optional[str]:
        """Wait for task to get a public IP address"""
        import time

        for _ in range(max_wait):
            try:
                response = self.ecs_client.describe_tasks(
                    cluster=self.cluster_name,
                    tasks=[task_arn]
                )

                if response['tasks']:
                    task = response['tasks'][0]

                    # Get ENI from task
                    for attachment in task.get('attachments', []):
                        if attachment['type'] == 'ElasticNetworkInterface':
                            for detail in attachment['details']:
                                if detail['name'] == 'networkInterfaceId':
                                    eni_id = detail['value']

                                    # Get public IP from ENI
                                    eni_response = self.ec2_client.describe_network_interfaces(
                                        NetworkInterfaceIds=[eni_id]
                                    )

                                    if eni_response['NetworkInterfaces']:
                                        association = eni_response['NetworkInterfaces'][0].get('Association', {})
                                        public_ip = association.get('PublicIp')

                                        if public_ip:
                                            return public_ip

                time.sleep(1)
            except Exception as e:
                logger.warning(f"Error waiting for public IP: {e}")
                break

        return None

    def _monitor_provisioning(self, task_arn: str, user_id: int, connection_id: str, reverb: ReverbService) -> None:
        """
        Background thread: polls ECS task status and broadcasts provisioning
        stages to the frontend via Reverb so the user can see live progress.
        Runs until the container reaches RUNNING (or fails/times out).
        """
        channel = f"private-ib-connection.{user_id}.{connection_id}"
        last_status: Optional[str] = None
        deadline = time.time() + 300  # give up after 5 minutes

        # Map of ECS lastStatus → (stage, human message)
        STATUS_MAP = {
            'PROVISIONING': ('provisioning', 'Setting up your environment...'),
            'PENDING':       ('provisioning', 'Almost there, loading components...'),
            'ACTIVATING':    ('running',      'Starting up, this may take a moment...'),
            'RUNNING':       ('running',      'Starting up, this may take a moment...'),
        }

        while time.time() < deadline:
            try:
                response = self.ecs_client.describe_tasks(
                    cluster=self.cluster_name,
                    tasks=[task_arn],
                )
                tasks = response.get('tasks', [])
                if not tasks:
                    time.sleep(5)
                    continue

                status = tasks[0].get('lastStatus', 'UNKNOWN')

                if status != last_status:
                    last_status = status
                    logger.info(f"ECS task {task_arn.split('/')[-1]} status → {status}")

                    if status in STATUS_MAP:
                        stage, message = STATUS_MAP[status]
                        reverb.trigger(channel, 'ib-provisioning-status', {
                            'stage': stage,
                            'message': message,
                        })

                    if status in ('RUNNING', 'ACTIVATING'):
                        break  # Python _ReverbLogHandler takes over from here

                    if status in ('STOPPED', 'DEPROVISIONED', 'DEACTIVATING'):
                        reverb.trigger(channel, 'ib-provisioning-status', {
                            'stage': 'error',
                            'message': 'Something went wrong. Please try again.',
                        })
                        break

                time.sleep(5)

            except Exception as e:
                logger.error(f"Error monitoring provisioning for {task_arn}: {e}")
                time.sleep(5)

    def _store_task_info(self, task_id: str, user_id: int, tags: List[Dict]) -> None:
        """Store task information in Redis"""
        try:
            timestamp = datetime.now(timezone.utc).timestamp()
            self.redis_client.set(f"task:{task_id}:user_id", user_id)
            self.redis_client.set(f"task:{task_id}:created_at", timestamp)
            self.redis_client.set(f"task:{task_id}:last_activity", timestamp)
            self.redis_client.set(f"task:{task_id}:status", "pending")
            self.redis_client.set(f"user:{user_id}:task_id", task_id)

            # Set expiry
            for key in [
                f"task:{task_id}:user_id",
                f"task:{task_id}:created_at",
                f"task:{task_id}:last_activity",
                f"task:{task_id}:status"
            ]:
                self.redis_client.expire(key, 7200)

        except Exception as e:
            logger.error(f"Failed to store task info in Redis: {e}")

    def _remove_task_info(self, task_id: str) -> None:
        """Remove task information from Redis"""
        try:
            user_id = self.redis_client.get(f"task:{task_id}:user_id")

            keys_to_delete = [
                f"task:{task_id}:user_id",
                f"task:{task_id}:created_at",
                f"task:{task_id}:last_activity",
                f"task:{task_id}:status",
                f"activity:{task_id}"
            ]

            if user_id:
                keys_to_delete.append(f"user:{user_id}:task_id")

            self.redis_client.delete(*keys_to_delete)

        except Exception as e:
            logger.error(f"Failed to remove task info from Redis: {e}")

    def _parse_task_info(self, task: dict) -> Dict:
        """Parse ECS task data into dictionary"""
        task_arn = task['taskArn']
        task_id = task_arn.split('/')[-1]

        # Extract tags
        tags = {}
        user_id = None
        for tag in task.get('tags', []):
            tags[tag['key']] = tag['value']
            if tag['key'] == 'user_id':
                user_id = int(tag['value'])

        # Get activity info from Redis
        last_activity_ts = self.redis_client.get(f"task:{task_id}:last_activity")
        last_activity = datetime.fromtimestamp(float(last_activity_ts)) if last_activity_ts else None

        created_at = task.get('createdAt')

        return {
            'task_id': task_id,
            'task_arn': task_arn,
            'user_id': user_id or 0,
            'status': task.get('lastStatus', 'UNKNOWN'),
            'desired_status': task.get('desiredStatus'),
            'created_at': created_at,
            'last_activity': last_activity,
            'tags': tags,
            'cpu': task.get('cpu'),
            'memory': task.get('memory')
        }
