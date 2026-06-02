from fastapi import APIRouter, HTTPException, Depends, Security, status
from fastapi.security import APIKeyHeader
from datetime import datetime
import logging

from ..models import (
    StartTaskRequest,
    StartTaskResponse,
    StopTaskRequest,
    StopTaskResponse,
    ListTasksResponse,
    CleanupTasksRequest,
    CleanupTasksResponse,
    FargateHealthResponse,
    TaskInfo,
    SessionTimeoutCheckRequest,
    SessionTimeoutCheckResponse,
)
from ..services.ecs_service import ECSService
from ..config import settings


logger = logging.getLogger(__name__)

router = APIRouter()

# API Key security
api_key_header = APIKeyHeader(name="X-API-Key", auto_error=True)


def verify_api_key(api_key: str = Security(api_key_header)):
    """Verify API key from request header"""
    if api_key != settings.api_key:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Invalid API key"
        )
    return api_key


# Dependency injection
def get_ecs_service():
    """Get ECSService instance"""
    return ECSService()


@router.get("/health", response_model=FargateHealthResponse)
async def health_check(ecs_service: ECSService = Depends(get_ecs_service)):
    """
    Health check endpoint for Fargate

    Returns service status and connection checks
    """
    try:
        logger.info(f"Fargate health fine")
        tasks = ecs_service.list_tasks()
        ecs_connected = ecs_service.check_connection()

        # ECS service also checks Redis internally
        redis_connected = True
        try:
            ecs_service.redis_client.ping()
        except Exception:
            redis_connected = False

        return FargateHealthResponse(
            status="healthy" if ecs_connected and redis_connected else "degraded",
            active_tasks=len(tasks),
            ecs_connected=ecs_connected,
            redis_connected=redis_connected,
            timestamp=datetime.utcnow()
        )
    except Exception as e:
        logger.error(f"Fargate health check failed: {e}")
        return FargateHealthResponse(
            status="unhealthy",
            active_tasks=0,
            ecs_connected=False,
            redis_connected=False,
            timestamp=datetime.utcnow()
        )


@router.post("/tasks/start", response_model=StartTaskResponse)
async def start_task(
    request: StartTaskRequest,
    ecs_service: ECSService = Depends(get_ecs_service),
    api_key: str = Depends(verify_api_key)
):
    """
    Start a new Fargate task with IB Gateway

    Requires API key authentication
    """
    try:
        logger.info(f"Starting Fargate task for user {request.user_id}, connection_id={repr(request.connection_id)}")

        task_id, public_ip, status_str = ecs_service.start_task(
            user_id=request.user_id,
            ib_credentials_encrypted=request.ib_credentials_encrypted,
            session_token=request.session_token,
            connection_id=request.connection_id,
            reverb_config=request.reverb_config,
            tags=request.tags,
            is_live=request.is_live if request.is_live is not None else True,
            periodic_sync_interval=request.periodic_sync_interval if request.periodic_sync_interval is not None else 300,
        )

        return StartTaskResponse(
            success=True,
            task_id=task_id,
            public_ip=public_ip,
            status=status_str,
            message=f"Fargate task {task_id} launched successfully"
        )

    except Exception as e:
        logger.error(f"Failed to start Fargate task: {e}")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Failed to start Fargate task: {str(e)}"
        )


@router.post("/tasks/{task_id}/stop", response_model=StopTaskResponse)
async def stop_task(
    task_id: str,
    request: StopTaskRequest = StopTaskRequest(),
    ecs_service: ECSService = Depends(get_ecs_service),
    api_key: str = Depends(verify_api_key)
):
    """
    Stop/terminate a specific Fargate task

    Requires API key authentication
    """
    try:
        logger.info(f"Stopping Fargate task {task_id}, reason: {request.reason}")

        success = ecs_service.stop_task(task_id, request.reason)

        return StopTaskResponse(
            success=success,
            task_id=task_id,
            message=f"Fargate task {task_id} stopped successfully"
        )

    except Exception as e:
        logger.error(f"Failed to stop Fargate task {task_id}: {e}")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Failed to stop Fargate task: {str(e)}"
        )


@router.get("/tasks", response_model=ListTasksResponse)
async def list_tasks(
    user_id: int = None,
    ecs_service: ECSService = Depends(get_ecs_service),
    api_key: str = Depends(verify_api_key)
):
    """
    List all running Fargate tasks

    Optionally filter by user_id

    Requires API key authentication
    """
    try:
        tasks = ecs_service.list_tasks(user_id=user_id)

        # Convert ECS task info to TaskInfo format
        task_infos = []
        for task in tasks:
            task_infos.append(TaskInfo(
                task_id=task['task_id'],
                task_arn=task['task_arn'],
                user_id=task['user_id'],
                status=task['status'],
                desired_status=task.get('desired_status'),
                created_at=task['created_at'],
                last_activity=task['last_activity'],
                tags=task['tags'],
                cpu=task.get('cpu'),
                memory=task.get('memory')
            ))

        return ListTasksResponse(
            success=True,
            tasks=task_infos,
            count=len(task_infos)
        )

    except Exception as e:
        logger.error(f"Failed to list Fargate tasks: {e}")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Failed to list Fargate tasks: {str(e)}"
        )


@router.post("/tasks/cleanup", response_model=CleanupTasksResponse)
async def cleanup_tasks(
    request: CleanupTasksRequest,
    ecs_service: ECSService = Depends(get_ecs_service),
    api_key: str = Depends(verify_api_key)
):
    """
    Stop all Fargate tasks matching the given tags

    WARNING: This will stop ALL matching tasks!

    Requires API key authentication
    """
    try:
        logger.warning(f"Fargate cleanup requested with tags: {request.tags}")

        stopped_task_ids = ecs_service.cleanup_by_tags(request.tags)

        return CleanupTasksResponse(
            success=True,
            stopped_tasks=stopped_task_ids,
            count=len(stopped_task_ids),
            message=f"Stopped {len(stopped_task_ids)} Fargate tasks"
        )

    except Exception as e:
        logger.error(f"Failed to cleanup Fargate tasks: {e}")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Failed to cleanup Fargate tasks: {str(e)}"
        )


@router.post("/tasks/{task_id}/activity")
async def update_activity(
    task_id: str,
    ecs_service: ECSService = Depends(get_ecs_service),
    api_key: str = Depends(verify_api_key)
):
    """
    Update the last activity timestamp for a Fargate task

    Called by Laravel when activity is detected

    Requires API key authentication
    """
    try:
        # Update activity in Redis
        from datetime import datetime
        ecs_service.redis_client.set(
            f"task:{task_id}:last_activity",
            datetime.utcnow().timestamp()
        )
        ecs_service.redis_client.expire(f"task:{task_id}:last_activity", 7200)

        return {
            "success": True,
            "task_id": task_id,
            "message": "Activity timestamp updated"
        }

    except Exception as e:
        logger.error(f"Failed to update activity for {task_id}: {e}")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Failed to update activity: {str(e)}"
        )


@router.post("/sessions/check-timeout", response_model=SessionTimeoutCheckResponse)
async def check_session_timeout(
    request: SessionTimeoutCheckRequest,
    ecs_service: ECSService = Depends(get_ecs_service),
    api_key: str = Depends(verify_api_key)
):
    """
    Receive a batch of active IB connections from PHP, check each one against
    the configured timeout_minutes, stop expired Fargate tasks, and return the
    list of terminated instance_ids so PHP can update the DB.

    Requires API key authentication
    """
    try:
        logger.info(
            f"Session timeout check: {len(request.sessions)} session(s), "
            f"timeout={request.timeout_minutes}m"
        )

        sessions_payload = [
            {
                'connection_id': s.connection_id,
                'instance_id': s.instance_id,
                'connected_at': s.connected_at,
            }
            for s in request.sessions
        ]

        terminated = ecs_service.check_and_terminate_expired_sessions(
            sessions=sessions_payload,
            timeout_minutes=request.timeout_minutes,
        )

        return SessionTimeoutCheckResponse(
            success=True,
            terminated_instance_ids=terminated,
            count=len(terminated),
            message=f"Terminated {len(terminated)} session(s) due to timeout"
        )

    except Exception as e:
        logger.error(f"Session timeout check failed: {e}")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Session timeout check failed: {str(e)}"
        )


@router.get("/tasks/{task_id}/status")
async def get_task_status(
    task_id: str,
    ecs_service: ECSService = Depends(get_ecs_service),
    api_key: str = Depends(verify_api_key)
):
    """
    Get detailed status of a specific Fargate task

    Requires API key authentication
    """
    try:
        tasks = ecs_service.list_tasks()
        task = next((t for t in tasks if t['task_id'] == task_id), None)

        if not task:
            raise HTTPException(
                status_code=status.HTTP_404_NOT_FOUND,
                detail=f"Fargate task {task_id} not found"
            )

        return {
            "success": True,
            "task": task
        }

    except HTTPException:
        raise
    except Exception as e:
        logger.error(f"Failed to get status for {task_id}: {e}")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail=f"Failed to get Fargate task status: {str(e)}"
        )
