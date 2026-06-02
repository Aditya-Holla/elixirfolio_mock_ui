#!/usr/bin/env python3
"""
IB Gateway Client for AWS Fargate

Simplified version that runs in Fargate containers
and can self-terminate ECS tasks.
"""

import os
import sys
import time
import argparse
import logging
from datetime import datetime

# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)


class FargateIBClient:
    """IB Gateway client for Fargate"""

    def __init__(self, user_id, session_token, laravel_url, idle_timeout, task_id):
        self.user_id = user_id
        self.session_token = session_token
        self.laravel_url = laravel_url
        self.idle_timeout = idle_timeout
        self.task_id = task_id
        self.last_activity = time.time()
        self.running = True

        logger.info(f"Initialized for user {user_id}, task {task_id}")

    def update_activity(self):
        """Update last activity timestamp"""
        self.last_activity = time.time()
        logger.debug("Activity updated")

    def get_idle_seconds(self):
        """Get idle time in seconds"""
        return int(time.time() - self.last_activity)

    def check_idle_timeout(self):
        """Check if idle timeout reached"""
        idle = self.get_idle_seconds()

        if idle >= self.idle_timeout:
            logger.warning(f"Idle timeout reached: {idle}s")
            self.terminate()
            return True

        if idle >= (self.idle_timeout - 15) and idle % 15 == 0:
            logger.info(f"Approaching idle timeout: {idle}s / {self.idle_timeout}s")

        return False

    def terminate(self):
        """Terminate the Fargate task"""
        logger.info("Terminating Fargate task...")

        try:
            import boto3

            # Get cluster and task info from environment or metadata
            cluster = os.getenv('ECS_CLUSTER', 'ib-gateway-cluster')
            region = os.getenv('AWS_REGION', 'us-east-1')

            # Create ECS client
            ecs = boto3.client('ecs', region_name=region)

            # Stop this task
            response = ecs.stop_task(
                cluster=cluster,
                task=self.task_id,
                reason='Idle timeout reached'
            )

            logger.info(f"Task {self.task_id} terminated successfully")

        except Exception as e:
            logger.error(f"Failed to terminate task: {e}")
            # Fallback: just exit (container will stop)
            logger.info("Exiting container...")

        self.running = False
        sys.exit(0)

    def run(self):
        """Main run loop"""
        logger.info("Starting IB Gateway Fargate Client")
        logger.info(f"Idle timeout: {self.idle_timeout}s")

        # TODO: Connect to Laravel WebSocket
        # TODO: Connect to IB Gateway
        # TODO: Handle commands

        # For now, simple idle monitoring
        check_interval = 10  # Check every 10 seconds

        while self.running:
            time.sleep(check_interval)

            # Check idle timeout
            if self.check_idle_timeout():
                break

            # Simulate activity (remove this in production)
            # In real implementation, activity is updated when commands received

        logger.info("Client stopped")


def main():
    """Main entry point"""
    parser = argparse.ArgumentParser(description='IB Gateway Fargate Client')
    parser.add_argument('--user-id', required=True, help='User ID')
    parser.add_argument('--session-token', required=True, help='Session token')
    parser.add_argument('--laravel-url', required=True, help='Laravel WebSocket URL')
    parser.add_argument('--idle-timeout', type=int, default=60, help='Idle timeout in seconds')
    parser.add_argument('--task-id', help='ECS Task ID')

    args = parser.parse_args()

    # Get task ID from ECS metadata if not provided
    task_id = args.task_id
    if not task_id:
        try:
            import requests
            metadata_uri = os.getenv('ECS_CONTAINER_METADATA_URI_V4')
            if metadata_uri:
                response = requests.get(f"{metadata_uri}/task")
                metadata = response.json()
                task_id = metadata.get('TaskARN', '').split('/')[-1]
        except Exception as e:
            logger.warning(f"Could not get task ID from metadata: {e}")
            task_id = "unknown"

    # Create and run client
    client = FargateIBClient(
        user_id=args.user_id,
        session_token=args.session_token,
        laravel_url=args.laravel_url,
        idle_timeout=args.idle_timeout,
        task_id=task_id
    )

    try:
        client.run()
    except KeyboardInterrupt:
        logger.info("Interrupted by user")
    except Exception as e:
        logger.error(f"Fatal error: {e}")
        sys.exit(1)


if __name__ == '__main__':
    main()
