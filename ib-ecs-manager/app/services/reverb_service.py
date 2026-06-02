import hashlib
import hmac
import json
import time
import logging
import urllib.request

logger = logging.getLogger(__name__)


class ReverbService:
    """Push events to Laravel Reverb via the Pusher HTTP API (stdlib only, no extra deps)"""

    def __init__(self, app_id: str, app_key: str, app_secret: str, host: str, port: str, scheme: str):
        self.app_id = app_id
        self.app_key = app_key
        self.app_secret = app_secret
        self.host = host
        self.port = str(port)
        # Reverb uses ws/wss externally but the HTTP API uses http/https
        self.scheme = 'https' if scheme in ('wss', 'https') else 'http'

    @classmethod
    def from_config(cls, reverb_config) -> 'ReverbService':
        return cls(
            app_id=reverb_config.app_id,
            app_key=reverb_config.app_key,
            app_secret=reverb_config.app_secret,
            host=reverb_config.host,
            port=reverb_config.port,
            scheme=reverb_config.scheme,
        )

    def trigger(self, channel: str, event: str, data: dict) -> bool:
        """
        Trigger a Pusher-protocol event on a channel via the Reverb HTTP API.
        Uses HMAC-SHA256 authentication (no extra libraries required).
        """
        try:
            path = f"/apps/{self.app_id}/events"

            body = json.dumps({
                "name": event,
                "channels": [channel],
                "data": json.dumps(data),
            })

            body_md5 = hashlib.md5(body.encode()).hexdigest()
            auth_timestamp = str(int(time.time()))

            # Params must be sorted alphabetically for the signature
            params = (
                f"auth_key={self.app_key}"
                f"&auth_timestamp={auth_timestamp}"
                f"&auth_version=1.0"
                f"&body_md5={body_md5}"
            )

            string_to_sign = f"POST\n{path}\n{params}"
            auth_signature = hmac.new(
                self.app_secret.encode(),
                string_to_sign.encode(),
                hashlib.sha256,
            ).hexdigest()

            url = (
                f"{self.scheme}://{self.host}:{self.port}{path}"
                f"?{params}&auth_signature={auth_signature}"
            )

            req = urllib.request.Request(
                url,
                data=body.encode(),
                headers={"Content-Type": "application/json"},
                method="POST",
            )

            with urllib.request.urlopen(req, timeout=5) as resp:
                success = resp.status == 200
                if not success:
                    logger.warning(f"Reverb returned HTTP {resp.status} for event '{event}'")
                return success

        except Exception as e:
            logger.warning(f"Reverb trigger failed — event='{event}' channel='{channel}': {e}")
            return False
