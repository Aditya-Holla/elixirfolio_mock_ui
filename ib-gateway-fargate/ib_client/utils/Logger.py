import json
import logging
import queue
import threading
from datetime import datetime, timezone

import coloredlogs

LOG_FILE_PATH = '/tmp/ib-gateway.log'

coloredlogs.COLOREDLOGS_DATE_FORMAT = "%m-%d-%Y %I:%M:%S %Z"
coloredlogs.DEFAULT_LOG_FORMAT = (
    f" %(asctime)s %(name)s[%(process)d] %(levelname)s %(message)s"
)
# All levels flow to container stdout → CloudWatch (developer visibility)
coloredlogs.install(logging.DEBUG)
logger = logging.getLogger()

# Suppress ib_insync's raw TWS wire-protocol debug messages — they are extremely
# verbose (every raw packet logged) and not useful outside ib_insync development.
logging.getLogger("ib_insync").setLevel(logging.INFO)


class _ReverbLogHandler(logging.Handler):
    """
    Forwards log records to Laravel via HTTP so the frontend can display
    real-time IB Gateway startup progress on the connecting screen.
    Runs in a background thread so it never blocks the main flow.
    """

    def __init__(self):
        super().__init__()
        self._queue = queue.Queue(maxsize=200)
        self._thread = threading.Thread(target=self._worker, daemon=True)
        self._thread.start()

    def _worker(self):
        # Lazy imports to avoid circular dependency: Api.py imports logger
        from ib_client.utils.Api import api  # noqa: PLC0415
        from ib_client.utils.Env import USER_AUTH_ID, CONNECTION_ID  # noqa: PLC0415

        while True:
            try:
                record = self._queue.get(timeout=1)
            except queue.Empty:
                continue

            user_id = USER_AUTH_ID
            if not user_id:
                continue

            try:
                api.post("/ib-gateway/logs", {
                    "user_id": user_id,
                    "connection_id": CONNECTION_ID,
                    "level": record.levelname,
                    "message": record.getMessage(),
                })
            except Exception:
                pass  # Never raise from the log handler worker

    def emit(self, record):
        # Prevent infinite recursion: if api.post() fails it calls logger.error(),
        # which would re-enter emit() on the same thread → infinite loop.
        if threading.current_thread() is self._thread:
            return
        try:
            self._queue.put_nowait(record)
        except queue.Full:
            pass  # Drop the message rather than block


_reverb_handler = _ReverbLogHandler()
_reverb_handler.setLevel(logging.INFO)
logger.addHandler(_reverb_handler)


class _JsonFileHandler(logging.Handler):
    """
    Appends log records as JSON lines to LOG_FILE_PATH so they can be
    fetched on demand and displayed in the UI.
    """

    def emit(self, record):
        entry = {
            "time": datetime.now(timezone.utc).strftime("%H:%M:%S"),
            "level": record.levelname,
            "message": record.getMessage(),
        }
        try:
            with open(LOG_FILE_PATH, 'a') as f:
                f.write(json.dumps(entry) + '\n')
        except Exception:
            pass  # Never raise from a log handler


_file_handler = _JsonFileHandler()
_file_handler.setLevel(logging.INFO)
logger.addHandler(_file_handler)
