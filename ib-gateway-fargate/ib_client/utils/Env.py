import os
from dotenv import load_dotenv

load_dotenv()


def get(key, is_boolean=False, default=None):
    value = os.getenv(key)

    if is_boolean:
        if value is None:
            return default if default is not None else False
        return value.lower() in ["yes", "y", "true"]

    return value if value is not None else default


USER_AUTH_ID = get("USER_AUTH_ID")
CONNECTION_ID = get("CONNECTION_ID")
TWS_USER_ID = get("TWS_USERID")
APP_ENV = get("APP_ENV", default="production")
APP_DEBUG = get("APP_DEBUG", is_boolean=True, default=False)
TRADING_MODE = get("TRADING_MODE", default="live")

# Reverb Configuration (replaces Pusher)
REVERB_APP_ID = get("REVERB_APP_ID", default="")
REVERB_APP_KEY = get("REVERB_APP_KEY", default="")
REVERB_APP_SECRET = get("REVERB_APP_SECRET", default="")
REVERB_HOST = get("REVERB_HOST", default="reverb")
REVERB_PORT = get("REVERB_PORT", default="8081")
REVERB_SCHEME = get("REVERB_SCHEME", default="ws")

API_DOMAIN = get("API_DOMAIN", default="https://mystockdna.com")
API_PREFIX_URL = get("API_PREFIX_URL", default="https://mystockdna.com/api")

ALGO_TRADING_ENABLED = get("ALGO_TRADING_ENABLED", is_boolean=True)
PERIODIC_SYNC_INTERVAL = int(get("PERIODIC_SYNC_INTERVAL", default=300))
