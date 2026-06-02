import logging
from apscheduler.schedulers.background import BackgroundScheduler
from datetime import datetime

from ..config import settings
from .ecs_service import ECSService


logger = logging.getLogger(__name__)


class MonitorService:
    """Background service to monitor ECS task idle timeouts"""

    def __init__(self, ecs_service: ECSService):
        """
        Initialize monitor service

        Args:
            ecs_service: ECSService instance
        """
        self.ecs_service = ecs_service
        self.scheduler = BackgroundScheduler()
        logger.info("MonitorService initialized")

    def start(self):
        """Start the background monitoring scheduler"""
        # Schedule idle task check
        self.scheduler.add_job(
            self._check_idle_tasks,
            'interval',
            seconds=settings.ecs_monitor_interval,
            id='check_idle_tasks',
            name='Check for idle ECS tasks',
            replace_existing=True
        )

        self.scheduler.start()
        logger.info(f"Monitor service started, checking every {settings.ecs_monitor_interval}s")

    def stop(self):
        """Stop the monitoring scheduler"""
        if self.scheduler.running:
            self.scheduler.shutdown(wait=False)
            logger.info("Monitor service stopped")

    def _check_idle_tasks(self):
        """
        Check all running ECS tasks for idle timeout

        This is a secondary layer of protection. Primary is task self-termination.
        """
        try:
            tasks = self.ecs_service.list_tasks()

            for task in tasks:
                idle_seconds = task.get('idle_seconds')
                task_id = task.get('task_id')
                user_id = task.get('user_id')

                if idle_seconds and idle_seconds > settings.ecs_idle_timeout:
                    logger.warning(
                        f"Task {task_id} (user {user_id}) "
                        f"has been idle for {idle_seconds}s (threshold: {settings.ecs_idle_timeout}s). "
                        f"Stopping..."
                    )

                    try:
                        self.ecs_service.stop_task(
                            task_id,
                            reason="idle_timeout_monitor"
                        )
                        logger.info(f"Stopped idle task {task_id}")
                    except Exception as e:
                        logger.error(f"Failed to stop idle task {task_id}: {e}")

        except Exception as e:
            logger.error(f"Error in idle task check: {e}")

    def get_status(self) -> dict:
        """Get monitor service status"""
        return {
            "running": self.scheduler.running,
            "jobs": len(self.scheduler.get_jobs()),
            "next_run": str(self.scheduler.get_jobs()[0].next_run_time) if self.scheduler.get_jobs() else None
        }
