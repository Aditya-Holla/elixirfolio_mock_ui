from pydantic import BaseModel, Field
from typing import Optional, Dict, List
from datetime import datetime
from enum import Enum


# ECS/Fargate Models

class TaskStatus(str, Enum):
    """ECS Fargate task status enum"""
    PROVISIONING = "PROVISIONING"
    PENDING = "PENDING"
    ACTIVATING = "ACTIVATING"
    RUNNING = "RUNNING"
    DEACTIVATING = "DEACTIVATING"
    STOPPING = "STOPPING"
    DEPROVISIONING = "DEPROVISIONING"
    STOPPED = "STOPPED"
    UNKNOWN = "UNKNOWN"


class ReverbConfig(BaseModel):
    """Reverb WebSocket configuration"""
    app_id: str = Field(..., description="Reverb app ID")
    app_key: str = Field(..., description="Reverb app key")
    app_secret: str = Field(..., description="Reverb app secret")
    host: str = Field(..., description="Reverb host")
    port: str = Field(..., description="Reverb port")
    scheme: str = Field(..., description="Reverb scheme (http/https/ws/wss)")


class StartTaskRequest(BaseModel):
    """Request model for starting a Fargate task

    Note: Credentials are ephemeral - encrypted in transit, passed to task,
    never stored by this service
    """
    user_id: int = Field(..., description="User ID from Laravel")
    ib_credentials_encrypted: str = Field(..., description="Encrypted IB credentials blob (username:password)")
    session_token: str = Field(..., description="Session token for WebSocket authentication")
    connection_id: str = Field(..., description="Database connection ID for tracking")
    reverb_config: ReverbConfig = Field(..., description="Reverb WebSocket configuration")
    is_live: Optional[bool] = Field(default=True, description="True for live trading, False for paper trading")
    periodic_sync_interval: Optional[int] = Field(default=300, description="Seconds between periodic data syncs in ib-gateway-fargate")
    tags: Optional[Dict[str, str]] = Field(default_factory=dict, description="Additional tags")


class TaskInfo(BaseModel):
    """Fargate task information model"""
    task_id: str
    task_arn: str
    user_id: int
    status: str
    desired_status: Optional[str] = None
    created_at: Optional[datetime] = None
    last_activity: Optional[datetime] = None
    idle_seconds: Optional[int] = None
    tags: Dict[str, str] = Field(default_factory=dict)
    cpu: Optional[str] = None
    memory: Optional[str] = None


class StartTaskResponse(BaseModel):
    """Response model for start task"""
    success: bool
    task_id: str
    public_ip: Optional[str] = None
    status: str
    message: str


class StopTaskRequest(BaseModel):
    """Request model for stopping a task"""
    reason: Optional[str] = Field(default="manual", description="Reason for stopping")


class StopTaskResponse(BaseModel):
    """Response model for stop task"""
    success: bool
    task_id: str
    message: str


class ListTasksResponse(BaseModel):
    """Response model for listing tasks"""
    success: bool
    tasks: List[TaskInfo]
    count: int


class CleanupTasksRequest(BaseModel):
    """Request model for tag-based task cleanup"""
    tags: Dict[str, str] = Field(..., description="Tags to filter tasks")


class CleanupTasksResponse(BaseModel):
    """Response model for task cleanup"""
    success: bool
    stopped_tasks: List[str]
    count: int
    message: str


class FargateHealthResponse(BaseModel):
    """Fargate health check response"""
    status: str
    active_tasks: int
    ecs_connected: bool
    redis_connected: bool
    timestamp: datetime


class SessionTimeoutItem(BaseModel):
    """A single active connection entry sent from PHP for timeout checking"""
    connection_id: int = Field(..., description="ib_connections.id from Laravel DB")
    instance_id: str = Field(..., description="Fargate task ID")
    connected_at: datetime = Field(..., description="When the IB session became connected")


class SessionTimeoutCheckRequest(BaseModel):
    """Batch request from PHP to check and terminate timed-out sessions"""
    timeout_minutes: int = Field(..., description="Maximum allowed session duration in minutes")
    sessions: List[SessionTimeoutItem] = Field(..., description="List of active connections to check")


class SessionTimeoutCheckResponse(BaseModel):
    """Response after checking and terminating timed-out sessions"""
    success: bool
    terminated_instance_ids: List[str]
    count: int
    message: str
