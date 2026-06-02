import logging
from contextlib import asynccontextmanager
from datetime import datetime, timezone
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware

from .config import settings
from .services.ecs_service import ECSService
from .services.monitor_service import MonitorService
from .api import ecs_routes


# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)

# Suppress noisy routine logs from third-party libraries
logging.getLogger('apscheduler.executors.default').setLevel(logging.WARNING)
logging.getLogger('apscheduler.scheduler').setLevel(logging.WARNING)

# Global service instances
monitor_service = None
_ecs_service = None


@asynccontextmanager
async def lifespan(app: FastAPI):
    """
    Lifespan context manager for FastAPI

    Handles startup and shutdown events
    """
    # Startup
    global monitor_service, _ecs_service

    logger.info("Starting IB ECS Manager...")
    logger.info(f"AWS Region: {settings.aws_region}")
    logger.info(f"Idle Timeout: {settings.ecs_idle_timeout}s")
    logger.info(f"Monitor Interval: {settings.ecs_monitor_interval}s")

    # Initialize services
    ecs_service = ECSService()
    _ecs_service = ecs_service

    # Check connections
    ecs_ok = ecs_service.check_connection()
    redis_ok = True
    try:
        ecs_service.redis_client.ping()
    except Exception:
        redis_ok = False

    logger.info(f"ECS Connection: {'OK' if ecs_ok else 'FAILED'}")
    logger.info(f"Redis Connection: {'OK' if redis_ok else 'FAILED'}")

    if not ecs_ok or not redis_ok:
        logger.error("Failed to establish required connections!")
    else:
        # Start monitor service
        monitor_service = MonitorService(ecs_service)
        monitor_service.start()
        logger.info("Monitor service started")

    logger.info("IB ECS Manager started successfully")

    yield

    # Shutdown
    logger.info("Shutting down IB ECS Manager...")
    if monitor_service:
        monitor_service.stop()
    logger.info("IB ECS Manager shutdown complete")


# Create FastAPI app
app = FastAPI(
    title="IB ECS Manager",
    description="ECS Fargate lifecycle manager for IB Gateway tasks",
    version="1.0.0",
    lifespan=lifespan
)

# CORS middleware
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # Configure appropriately for production
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Include routes
app.include_router(ecs_routes.router, prefix="/api/v1/fargate", tags=["fargate"])


@app.get("/")
async def root():
    """Root endpoint"""
    return {
        "service": "IB ECS Manager",
        "version": "1.0.0",
        "status": "running"
    }


@app.get("/health")
async def health():
    """Simple health check endpoint (no auth required)"""
    try:
        ecs_service = _ecs_service
        if ecs_service is None:
            return {
                "status": "unhealthy",
                "error": "Service not initialized",
                "timestamp": datetime.now(timezone.utc).isoformat(),
            }

        tasks = ecs_service.list_tasks()
        ecs_connected = ecs_service.check_connection()
        redis_connected = True
        try:
            ecs_service.redis_client.ping()
        except Exception:
            redis_connected = False

        return {
            "status": "healthy" if ecs_connected and redis_connected else "degraded",
            "active_tasks": len(tasks),
            "ecs_connected": ecs_connected,
            "redis_connected": redis_connected,
            "timestamp": datetime.now(timezone.utc).isoformat(),
        }
    except Exception as e:
        return {
            "status": "unhealthy",
            "error": str(e),
            "timestamp": datetime.now(timezone.utc).isoformat(),
        }


if __name__ == "__main__":
    import uvicorn

    uvicorn.run(
        "app.main:app",
        host=settings.api_host,
        port=settings.api_port,
        reload=False,
        log_level="info"
    )
