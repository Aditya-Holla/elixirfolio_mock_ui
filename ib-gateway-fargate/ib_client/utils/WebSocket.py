import json
import threading
from time import sleep
import websocket
import requests

from ib_client.utils.Env import (
    REVERB_HOST,
    REVERB_APP_KEY,
    REVERB_APP_SECRET,
    REVERB_PORT,
    REVERB_SCHEME,
    API_DOMAIN,
)
from ib_client.utils.Logger import logger
from ib_client.utils.Api import api


class WebSocket:
    """
    WebSocket client for Laravel Reverb
    Compatible with Pusher protocol
    """

    def __init__(self, channels=None):
        self.channels = channels or []
        self.ws = None
        self.connected = False
        self.subscribed_channels = []
        self.ws_thread = None
        self.socket_id = None

    def setChannels(self, channels):
        """Set channels to subscribe to"""
        self.channels = channels
        logger.debug(f">>> Channels configured: {len(channels)} channels")

    def on_message(self, ws, message):
        """Handle incoming WebSocket messages"""
        try:
            data = json.loads(message)
            event_name = data.get("event")
            channel_name = data.get("channel")

            # Handle connection established
            if event_name == "pusher:connection_established":
                logger.debug(">>> Reverb connection established")
                # Extract socket_id from connection data
                connection_data = json.loads(data.get("data", "{}"))
                self.socket_id = connection_data.get("socket_id")
                logger.debug(f">>> Socket ID: {self.socket_id}")
                self.connected = True
                # Subscribe to all configured channels
                self.subscribe_to_channels()
                return

            # Handle subscription success
            if event_name == "pusher_internal:subscription_succeeded":
                logger.debug(f">>> Successfully subscribed to channel: {channel_name}")
                return

            # Handle subscription error
            if event_name == "pusher:error":
                logger.error(f">>> Pusher error: {data}")
                return

            # Handle actual events from channels
            if channel_name:
                for channel_config in self.channels:
                    if channel_config.get("name") == channel_name:
                        events = channel_config.get("events", {})
                        if event_name in events:
                            handler = events[event_name]
                            payload = data.get("data", "{}")

                            # Log event received
                            logger.debug(
                                f">>> Event received: {event_name} on channel: {channel_name}"
                            )

                            # Execute handler
                            try:
                                handler(payload)
                            except Exception as e:
                                logger.error(
                                    f">>> Error executing handler for {event_name}: {e}"
                                )
                                import traceback

                                logger.error(traceback.format_exc())
                        break

        except json.JSONDecodeError as e:
            logger.error(f">>> Failed to parse WebSocket message: {e}")
            logger.error(f">>> Raw message: {message}")
        except Exception as e:
            logger.error(f">>> Error handling WebSocket message: {e}")
            import traceback

            logger.error(traceback.format_exc())

    def on_error(self, ws, error):
        """Handle WebSocket errors"""
        logger.error(f">>> WebSocket error: {error}")

    def on_close(self, ws, close_status_code, close_msg):
        """Handle WebSocket connection close"""
        logger.warning(
            f">>> WebSocket connection closed. Status: {close_status_code}, Message: {close_msg}"
        )
        self.connected = False

        # Attempt to reconnect after 5 seconds
        logger.debug(">>> Attempting to reconnect in 5 seconds...")
        sleep(5)
        self.initialize()

    def on_open(self, ws):
        """Handle WebSocket connection open"""
        logger.debug(">>> WebSocket connection opened to Reverb")

    def get_channel_auth(self, channel_name):
        """Get authentication for private/presence channels from Laravel"""
        if not self.socket_id:
            logger.error(">>> Cannot authenticate: socket_id not available")
            return None

        # Check if auth header is set
        if "Authorization" not in api.headers:
            logger.error(
                ">>> Cannot authenticate channel: No Authorization header set. Check if /generate-token succeeded."
            )
            return None

        try:
            logger.debug(
                f">>> Requesting channel auth for {channel_name} with socket_id: {self.socket_id}"
            )
            full_url = f"{API_DOMAIN}/broadcasting/auth"

            try:
                response = requests.post(
                    full_url,
                    json={"socket_id": self.socket_id, "channel_name": channel_name},
                    headers=api.headers,
                )
            except requests.exceptions.RequestException as e:
                logger.error(f">>> Request to broadcasting/auth failed: {e}")
                return None

            if response is not None:
                logger.debug(
                    f">>> Broadcasting auth response - Status: {response.status_code}, Body: {response.text[:500] if response.text else 'Empty'}"
                )

                if response.status_code == 200:
                    auth_data = json.loads(response.text)
                    logger.debug(
                        f">>> Channel authentication received for {channel_name}"
                    )
                    return auth_data.get("auth")
                else:
                    logger.error(
                        f">>> Failed to get channel auth. Status: {response.status_code}"
                    )
                    return None
            else:
                logger.error(">>> Failed to get channel auth - No response from API")
                return None
        except json.JSONDecodeError as e:
            logger.error(f">>> Error parsing channel auth response: {e}")
            logger.error(
                f">>> Response was: {response.text[:500] if response and response.text else 'Empty/None'}"
            )
            return None
        except Exception as e:
            logger.error(f">>> Error getting channel auth: {e}")
            return None

    def subscribe_to_channels(self):
        """Subscribe to all configured channels"""
        if not self.ws or not self.connected:
            logger.warning(">>> Cannot subscribe: WebSocket not connected")
            return

        for channel_config in self.channels:
            channel_name = channel_config.get("name")

            # Build subscribe message
            subscribe_msg = {
                "event": "pusher:subscribe",
                "data": {"channel": channel_name},
            }

            # Add auth for private/presence channels
            if channel_name.startswith("private-") or channel_name.startswith(
                "presence-"
            ):
                auth = self.get_channel_auth(channel_name)
                if auth:
                    subscribe_msg["data"]["auth"] = auth
                else:
                    logger.error(f">>> Skipping {channel_name}: authentication failed")
                    continue

            try:
                self.ws.send(json.dumps(subscribe_msg))
                self.subscribed_channels.append(channel_name)
                logger.debug(f">>> Subscribing to channel: {channel_name}")
            except Exception as e:
                logger.error(f">>> Failed to subscribe to {channel_name}: {e}")

    def initialize(self):
        """Initialize WebSocket connection to Reverb"""
        # Build WebSocket URL
        protocol = "wss" if REVERB_SCHEME == "https" else "ws"
        url = f"{protocol}://{REVERB_HOST}:{REVERB_PORT}/app/{REVERB_APP_KEY}?protocol=7&client=python&version=1.0.0"

        logger.debug(f">>> Connecting to Reverb WebSocket at: {url}")

        # Enable trace for debugging (can be disabled in production)
        # websocket.enableTrace(True)
        headers = {
            "User-Agent": "TradingBot/1.0.0 MyStockDna-WebSocket-Client",
        }
        # Create WebSocket application
        self.ws = websocket.WebSocketApp(
            url,
            on_open=self.on_open,
            on_message=self.on_message,
            on_error=self.on_error,
            on_close=self.on_close,
            header=headers,
        )

        # Run WebSocket in a separate thread
        self.ws_thread = threading.Thread(
            target=self.ws.run_forever,
            kwargs={
                "ping_interval": 20,
                "ping_timeout": 10,
            },
            daemon=True,
        )
        self.ws_thread.start()

        logger.debug(">>> Reverb WebSocket client started")

        # Keep main thread alive
        while True:
            sleep(3)

            # Check if WebSocket is still connected
            if not self.ws.sock or not self.ws.sock.connected:
                logger.warning(">>> WebSocket disconnected, attempting reconnect...")
                break

