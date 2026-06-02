import json
import os
import sys
from time import sleep

from ib_client.core.IBClient import IBClient
from ib_client.core.IBUser import IBUser
from ib_client.core.ib.helpers import reportActivity
from ib_client.utils.Api import api
from ib_client.utils.Env import CONNECTION_ID, PERIODIC_SYNC_INTERVAL
from ib_client.utils.Logger import logger
from ib_client.utils.Thread import Thread
from ib_client.utils.WebSocket import WebSocket


class ConnectionManager:
    def __init__(
        self, ib_client: IBClient, ib_user: IBUser, websocket: WebSocket = None
    ):
        self.ib_client = ib_client
        self.ib_user = ib_user
        self.websocket = websocket

        events = {
            "connectedEvent": self.connectedEvent,
            "disconnectedEvent": self.disconnectedEvent,
            "errorEvent": self.errorEvent,
        }

        ib_client.setEvents(events)

    def heartbeat(self):
        while True:
            api.post("/connection-status", {
                'user_id': self.ib_user.id,
                'connection_id': CONNECTION_ID,
            })
            sleep(10)

    def periodic_data_sync(self):
        """
        Runs every 5 minutes in a separate thread after connection is established.
        Fetches positions, account details, trades, and IB user accounts and sends to API.
        """
        sync_interval = PERIODIC_SYNC_INTERVAL
        while True:
            sleep(sync_interval)
            try:
                logger.info(">>> [PeriodicSync] Starting scheduled data sync...")
                payload = json.dumps({
                    "user_id": self.ib_user.id,
                    "connection_id": CONNECTION_ID,
                })

                self.ib_user.get_ib_user_accounts(payload)
                self.ib_user.get_positions(payload)
                self.ib_user.get_account_details(payload)
                self.ib_user.get_trades(payload)

                logger.info(">>> [PeriodicSync] Scheduled data sync dispatched.")
            except Exception as e:
                logger.error(f">>> [PeriodicSync] Error during periodic sync: {e}")

    def connectedEvent(self):
        logger.info(">>> IB client connected.")
        self.ib_user.initialize()

        if self.websocket is not None:
            self.websocket.setChannels(self.ib_user.getChannels())
            websocket_activity = Thread(self.websocket.initialize, "Websocket")
            websocket_activity.start()

        heartbeat_activity = Thread(self.heartbeat, "HeartBeat")
        heartbeat_activity.start()

        periodic_sync_activity = Thread(self.periodic_data_sync, "PeriodicDataSync")
        periodic_sync_activity.start()

        reportActivity("started:trading-bot", "Trading bot initialized.")

        # Auto-fetch IB user accounts after connection is established
        self.ib_user.get_ib_user_accounts(json.dumps({
            "connection_id": CONNECTION_ID,
            "user_id": self.ib_user.id,
        }))

    def disconnectedEvent(self):
        logger.info(
            "\n\n\n=============\n\n>>> IB client disconnected. Restarting in 30 seconds...\n\n=============\n\n"
        )
        reportActivity("restart-trading-bot", "Restarting trading bot")
        sleep(10)
        os.system("supervisorctl restart ib-client")

    @staticmethod
    def errorEvent(reqId, errorCode, errorString, contract):
        error = {
            "request_id": reqId,
            "status": errorCode,
            "message": errorString,
            "contract": contract,
        }

        divider = "\n------------------------------------------------------------------------------\n"
        logger.warning(f"\n{divider}{error}{divider}")

        if errorCode == "1100":
            # return api.post(f"/{self.id}/disconnected", error)
            pass
        if errorCode == "1101" or errorCode == "1102":
            # return api.post(f"/{self.id}/connected", error)
            pass

        # api.post(f"/{self.id}/error", error)
        reportActivity(
            errorCode, errorString, {"request_id": reqId, "contract": contract}
        )

    def connect(self):
        connection_attempt = 0
        while not self.ib_client.isConnected():
            try:
                connection_attempt += 1

                logger.info(f"Attempting to connect: {connection_attempt}")
                self.ib_client.connect()
            except:
                if connection_attempt >= 10:
                    logger.error(
                        "Max number of attempts reached. Restarting container..."
                    )
                    self.ib_client.disconnect()
                    self.ib_client.sleep(5)
                    os.system("supervisorctl restart ib-client")

                logger.error("Failed to connect. Reconnecting after 10 sec...")
                self.ib_client.sleep(30)
