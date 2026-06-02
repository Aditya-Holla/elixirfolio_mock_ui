from pydantic_settings import BaseSettings
from typing import Optional


class Settings(BaseSettings):
    """Application configuration settings"""

    # AWS Configuration
    aws_region: str = "us-east-1"
    aws_access_key_id: Optional[str] = None
    aws_secret_access_key: Optional[str] = None

    # ECS/Fargate Configuration
    ecs_cluster_name: str = "ib-gateway-cluster"
    ecs_task_definition: str = "ib-gateway-task-1024cpu-2gb"
    ecs_container_name: str = "ib-gateway"
    ecs_vpc_id: str = ""
    ecs_subnet_ids: str = ""  # Comma-separated subnet IDs
    ecs_security_group_id: str = ""
    ecs_assign_public_ip: str = "ENABLED"
    ecr_repository_uri: str = ""
    task_execution_role_arn: str = ""
    task_role_arn: str = ""
    ecs_task_cpu: str = "1024"
    ecs_task_memory: str = "2048"

    # Task Settings
    ecs_idle_timeout: int = 60  # seconds
    ecs_monitor_interval: int = 15  # check every 15 seconds

    # Tagging
    ecs_project_tag: str = "mystockdna"
    ecs_service_tag: str = "ib-gateway"

    # Laravel Configuration
    laravel_ws_url: str

    # Redis Configuration
    redis_host: str = "redis"
    redis_port: int = 6379
    redis_db: int = 2

    # API Configuration
    api_key: str
    api_host: str = "0.0.0.0"
    api_port: int = 8000

    # IB Gateway API Configuration
    ib_gateway_api_prefix_url: str = "https://mystockdna.com/api"

    class Config:
        env_file = ".env"
        case_sensitive = False


settings = Settings()
