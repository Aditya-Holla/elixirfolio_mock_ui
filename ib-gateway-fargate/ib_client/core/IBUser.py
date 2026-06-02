import asyncio
import json
import sys
import os
import traceback
from time import time, sleep

from ib_insync import Trade, Position
from ib_client.core.IBClient import IBClient
from ib_client.core.ib.helpers import reportActivity
from ib_client.utils.Api import api
from ib_client.utils.Env import TWS_USER_ID, USER_AUTH_ID, CONNECTION_ID
from ib_client.utils.Logger import LOG_FILE_PATH
from ib_client.utils.Logger import logger
from ib_client.core.ib.ManualContract import ManualContract
from ib_client.core.ib.ManualOrder import ManualOrder
from ib_client.core.trading.TradingAccount import TradingAccount


class IBUser:
    def __init__(self, ib_client: IBClient, loop=None):
        self.id = None
        self.tws_user_id = None
        self.portfolio_subscriptions = {}
        self.ib_client = ib_client
        self.loop = loop

    @staticmethod
    def authenticate():
        if not USER_AUTH_ID:
            logger.error(
                ">>> Authentication failed - USER_AUTH_ID environment variable is not set"
            )
            return False

        logger.debug(f">>> Authenticating with USER_AUTH_ID: {USER_AUTH_ID}")
        response = api.post("/generate-token", {"user_id": USER_AUTH_ID})

        if response and response.status_code == 201:
            try:
                token = json.loads(response.text)["data"].get("token")
                if token:
                    api.setAuthorizationHeader(token)
                    logger.info(">>> Authentication successful - Bearer token set")
                    return True
                else:
                    logger.error(">>> Authentication failed - No token in response")
                    return False
            except (json.JSONDecodeError, KeyError) as e:
                logger.error(f">>> Authentication failed - Error parsing response: {e}")
                logger.error(f">>> Response text: {response.text}")
                return False
        elif response:
            logger.error(
                f">>> Authentication failed with status {response.status_code}"
            )
            logger.error(f">>> Response text: {response.text}")
            return False
        else:
            logger.error(">>> Authentication failed - Could not reach API")
            return False

    def getUser(self):
        response = api.get("/me")

        if not response:
            logger.error(">>> Failed to get user - Could not reach API")
            return

        if response.status_code == 200:
            user = json.loads(response.text)["data"]
            self.id = user.get("id")
            self.tws_user_id = user.get("tws_user_id")
        elif response.status_code == 401:
            logger.error(">>> Authentication failed (401). Restarting in 60 seconds...")
            self.ib_client.ib.sleep(60)
            os.system("supervisorctl restart ib-client")
        else:
            logger.error(
                f">>> Failed to initialize user. Status: {response.status_code}"
            )

    def setPortfolioSubscriptions(self, account):
        for portfolio_id in account.portfolio_subscriptions.keys():
            if portfolio_id in self.portfolio_subscriptions:
                self.portfolio_subscriptions[portfolio_id].append(account.account_id)
            else:
                self.portfolio_subscriptions[portfolio_id] = [account.account_id]

    def initialize(self):
        self.authenticate()
        self.getUser()
        logger.debug(self)

    def reconfigure(self, *args, **kwargs):
        # Note: Instead of reconfigure we restart the script
        os.system("supervisorctl restart ib-client")

    def getChannels(self):
        return [
            {
                "name": f"private-interactive-broker-connections.{self.id}.{CONNECTION_ID}",
                "events": {
                    "reconfigure": self.reconfigure,
                    "manual-trades": self.placeManualTrades,
                    "cancel-manual-trades": self.cancelManualTrades,
                    "positions": self.get_positions,
                    "account-details": self.get_account_details,
                    "trades": self.get_trades,
                    "place_trades": self.place_trades,
                    "ib-user-accounts": self.get_ib_user_accounts,
                    "ib-logs": self.get_logs,
                },
            }
        ]

    def placeManualTrades(self, *args, **kwargs):
        data = json.loads(args[0])
        trades = data.get("trades")

        async def _run():
            logger.info(">>> Manual Trade Event Received....")
            for trade in trades:
                (
                    account_id,
                    security_type,
                    symbol,
                    action,
                    quantity,
                    options,
                ) = trade.values()

                if type(options) == list:
                    options = {}

                order = ManualOrder(account_id, action, quantity, options).get()
                contract = ManualContract(security_type, symbol, options).get()

                self.ib_client.ib.placeOrder(contract, order)

            await asyncio.sleep(5)
            self.syncTrades()
            self.syncAccounts()

        asyncio.run_coroutine_threadsafe(_run(), self.loop)

    def get_positions(self, *args, **kwargs):
        # Get account_id from event payload, or use None to get all accounts
        data = json.loads(args[0]) if args else {}
        account_id = data.get("account_id")
        user_id = data.get("user_id")

        if account_id:
            account = TradingAccount(account_id)
            positionsData = self.ib_client.get_positions(account)
        else:
            # If no account_id provided, get positions for all accounts
            positionsData = []
            for position in self.ib_client.ib.positions():
                positionsData.append(
                    {
                        "account_id": position.account,
                        "contract": {
                            "symbol": position.contract.symbol,
                            "type": position.contract.secType,
                        },
                        "quantity": position.position,
                        "average_cost": position.avgCost,
                    }
                )

        logger.debug(positionsData)
        payload = {
            "positions": positionsData,
            "service": "positions",
            "user_id": user_id,
            "connection_id": CONNECTION_ID,
        }
        response = api.post("/ib-gateway-response", payload)
        if response and response.status_code == 200:
            logger.debug(f">>> Positions SENT successfully to Laravel!")
        else:
            logger.error(f">>> ❌ Failed to send positions to Laravel")
            if response:
                logger.error(f">>> Status: {response.status_code}")
                logger.error(f">>> Response: {response.text}")

    def get_account_details(self, *args, **kwargs):
        """
        Handle account-details event from WebSocket.
        Fetches account summary from IB Gateway and sends it to Laravel.
        """
        data = json.loads(args[0]) if args else {}
        user_defined_account_id = data.get("account_id", "")
        user_id = data.get("user_id")

        async def _run():
            try:
                logger.debug(
                    f">>> Fetching account details for account: {user_defined_account_id or 'ALL'}"
                )

                # Get account summary from IB Gateway
                all_account_summary = await self.ib_client.getAccountSummary()
                account_summary = await self.ib_client.getAccountSummary(
                    user_defined_account_id
                )

                account_ids_set = set()
                for item in all_account_summary:
                    account_id = item.get("account_id")
                    if account_id:
                        account_ids_set.add(account_id)

                account_ids_list = sorted(list(account_ids_set))

                logger.debug(
                    f">>> Found {len(account_ids_list)} account IDs: {account_ids_list}"
                )

                account_details = {
                    "user_id": user_id,
                    "account_id": user_defined_account_id,
                    "number_of_accounts": len(account_ids_list),
                    "account_ids": account_ids_list,
                    "net_liquidation": next(
                        (
                            item["value"]
                            for item in account_summary
                            if item["tag"] == "NetLiquidation"
                        ),
                        None,
                    ),
                    "cash": next(
                        (
                            item["value"]
                            for item in account_summary
                            if item["tag"] == "TotalCashValue"
                        ),
                        None,
                    ),
                }

                # Prepare response payload
                payload = {
                    "service": "account-details",
                    "account_details": account_details,
                    "connection_id": CONNECTION_ID,
                    "timestamp": asyncio.get_event_loop().time(),
                }

                logger.debug(
                    f">>> Account details fetched: {len(account_summary)} items"
                )

                # Send to Laravel API
                response = api.post("/ib-gateway-response", payload)

                if response and response.status_code == 200:
                    logger.debug(f">>> Account details SENT successfully to Laravel!")
                else:
                    logger.error(f">>> ❌ Failed to send account details to Laravel")
                    if response:
                        logger.error(f">>> Status: {response.status_code}")
                        logger.error(f">>> Response: {response.text}")

            except Exception as e:
                logger.error(f">>> Failed to fetch account details: {e}")
                logger.error(sys.exc_info())
                logger.error(traceback.format_exc())

        asyncio.run_coroutine_threadsafe(_run(), self.loop)

    def get_trades(self, *args, **kwargs):
        """
        Handle trades event from WebSocket.
        Fetches trades from IB Gateway and sends them to Laravel.
        """
        data = json.loads(args[0]) if args else {}
        user_id = data.get("user_id")
        account_id = data.get("account_id")

        async def _run():
            try:
                logger.debug(
                    f">>> Fetching trades for user: {user_id}, account: {account_id or 'ALL'}"
                )

                # Get all trades from IB Gateway
                all_trades = self.ib_client.getTrades()

                # Filter by account_id if provided
                if account_id:
                    trades_data = [
                        trade
                        for trade in all_trades
                        if trade.get("order", {}).get("account_id") == account_id
                    ]
                    logger.debug(
                        f">>> Found {len(trades_data)} trades for account {account_id}"
                    )
                else:
                    trades_data = all_trades
                    logger.debug(f">>> Found {len(trades_data)} total trades")

                # Prepare response payload
                payload = {
                    "user_id": user_id,
                    "account_id": account_id,
                    "trades": trades_data,
                    "count": len(trades_data),
                    "service": "trades",
                    "connection_id": CONNECTION_ID,
                    "timestamp": asyncio.get_event_loop().time(),
                }

                logger.debug(f">>> Trades fetched: {len(trades_data)} trades")

                # Send to Laravel API
                response = api.post("/ib-gateway-response", payload)

                if response and response.status_code == 200:
                    logger.debug(f">>> Trades SENT successfully to Laravel!")
                else:
                    logger.error(f">>> ❌ Failed to send trades to Laravel")
                    if response:
                        logger.error(f">>> Status: {response.status_code}")
                        logger.error(f">>> Response: {response.text}")

            except Exception as e:
                logger.error(f">>> Failed to fetch trades: {e}")
                logger.error(sys.exc_info())
                logger.error(traceback.format_exc())

        asyncio.run_coroutine_threadsafe(_run(), self.loop)

    async def _place_orders_logic(self, trades, account_id, security_type="STK"):
        """
        Helper method to place orders in IB Gateway.
        Takes trades in format: [{"ticker_symbol": ..., "action": ..., "quantity": ...}]
        """
        if not trades:
            logger.debug(">>> No trades to place")
            return []

        logger.debug(f">>> Placing {len(trades)} trades in IB Gateway...")

        for trade in trades:
            ticker_symbol = trade["ticker_symbol"]
            action = trade["action"]
            quantity = trade["quantity"]
            options = {}

            order = ManualOrder(account_id, action, quantity, options).get()
            contract = ManualContract(security_type, ticker_symbol, options).get()

            self.ib_client.ib.placeOrder(contract, order)
            logger.info(f">>> Placed order: {action} {quantity} {ticker_symbol}")

        # Wait for orders to be placed
        await asyncio.sleep(5)

        # Get updated trades from IB Gateway
        all_trades = self.ib_client.getTrades()
        trades_data = [
            trade
            for trade in all_trades
            if trade.get("order", {}).get("account_id") == account_id
        ]

        logger.debug(
            f">>> After placing trades, found {len(trades_data)} trades for account {account_id}"
        )
        return trades_data

    def place_trades(self, *args, **kwargs):
        """
        Place pre-calculated trades in IB Gateway.
        Trades are calculated on the frontend and sent directly.
        """
        data = json.loads(args[0]) if args else {}
        trades = data.get("trades", [])
        user_defined_account_id = data.get("account_id", "")
        user_id = data.get("user_id")
        security_type = data.get("security_type", "STK")  # Default to stock

        async def _run():
            try:
                logger.debug(
                    f">>> Placing {len(trades)} trades for account: {user_defined_account_id}"
                )

                if not trades:
                    logger.debug(">>> No trades to place")
                    return

                # Use helper method to place orders
                ib_trades = await self._place_orders_logic(
                    trades, user_defined_account_id, security_type
                )

                # Prepare response payload
                payload = {
                    "user_id": user_id,
                    "account_id": user_defined_account_id,
                    "trades_placed": trades,
                    "trades_count": len(trades),
                    "ib_trades": ib_trades,
                    "service": "place-trades",
                    "connection_id": CONNECTION_ID,
                    "timestamp": asyncio.get_event_loop().time(),
                }

                # Send to Laravel API
                response = api.post("/ib-gateway-response", payload)

                if response and response.status_code == 200:
                    logger.debug(f">>> Placed trades SENT successfully to Laravel!")
                else:
                    logger.error(f">>> ❌ Failed to send placed trades to Laravel")
                    if response:
                        logger.error(f">>> Status: {response.status_code}")
                        logger.error(f">>> Response: {response.text}")

            except Exception as e:
                logger.error(f">>> Failed to place trades: {e}")
                logger.error(sys.exc_info())
                logger.error(traceback.format_exc())

        asyncio.run_coroutine_threadsafe(_run(), self.loop)

    def get_ib_user_accounts(self, *args, **kwargs):
        """
        Handle ib-user-accounts event from WebSocket.
        Fetches all account details (account_id, net_liquidation, cash) for all accounts
        linked to the IB Gateway and sends them to Laravel.
        """
        data = json.loads(args[0]) if args else {}
        connection_id = data.get("connection_id", "")
        user_id = data.get("user_id")

        async def _run():
            try:
                logger.debug(
                    f">>> Fetching IB user accounts for user: {user_id}, connection: {connection_id}"
                )

                # Get account summary from IB Gateway for all accounts
                account_summary = await self.ib_client.getAccountSummary()

                # Extract unique account IDs
                account_ids_set = set()
                for item in account_summary:
                    account_id = item.get("account_id")
                    if account_id:
                        account_ids_set.add(account_id)

                account_ids_list = sorted(list(account_ids_set))
                logger.debug(
                    f">>> Found {len(account_ids_list)} account IDs: {account_ids_list}"
                )

                # Build accounts list with details for each account
                accounts_list = []
                for account_id in account_ids_list:
                    # Filter account summary for this specific account
                    account_items = [
                        item for item in account_summary
                        if item.get("account_id") == account_id
                    ]

                    # Extract net_liquidation and cash for this account
                    net_liquidation = next(
                        (
                            item["value"]
                            for item in account_items
                            if item["tag"] == "NetLiquidation"
                        ),
                        None,
                    )
                    cash = next(
                        (
                            item["value"]
                            for item in account_items
                            if item["tag"] == "TotalCashValue"
                        ),
                        None,
                    )

                    accounts_list.append({
                        "account_id": account_id,
                        "net_liquidation": net_liquidation,
                        "cash": cash,
                    })

                    logger.debug(
                        f">>> Account {account_id}: net_liquidation={net_liquidation}, cash={cash}"
                    )

                # Build the accounts response structure
                accounts = {
                    "user_id": user_id,
                    "connection_id": connection_id,
                    "accounts": accounts_list,
                }

                # Prepare response payload
                payload = {
                    "service": "ib-user-accounts",
                    "accounts": accounts,
                    "connection_id": CONNECTION_ID,
                    "timestamp": asyncio.get_event_loop().time(),
                }

                logger.debug(
                    f">>> IB user accounts fetched: {len(accounts_list)} accounts"
                )

                # Send to Laravel API
                response = api.post("/ib-gateway-response", payload)

                if response and response.status_code == 200:
                    logger.debug(f">>> IB user accounts SENT successfully to Laravel!")
                else:
                    logger.error(f">>> ❌ Failed to send IB user accounts to Laravel")
                    if response:
                        logger.error(f">>> Status: {response.status_code}")
                        logger.error(f">>> Response: {response.text}")

            except Exception as e:
                logger.error(f">>> Failed to fetch IB user accounts: {e}")
                logger.error(sys.exc_info())
                logger.error(traceback.format_exc())

        asyncio.run_coroutine_threadsafe(_run(), self.loop)

    def get_logs(self, *args, **kwargs):
        """
        Handle logs event from WebSocket.
        Reads the local JSON log file and sends the last 500 entries to Laravel.
        """
        data = json.loads(args[0]) if args else {}
        user_id = data.get("user_id")

        logs = []
        try:
            with open(LOG_FILE_PATH, 'r') as f:
                lines = f.readlines()
            for line in lines[-500:]:
                line = line.strip()
                if line:
                    try:
                        entry = json.loads(line)
                        if entry.get("level") != "DEBUG":
                            logs.append(entry)
                    except Exception:
                        pass
        except FileNotFoundError:
            pass

        payload = {
            "service": "ib-logs",
            "user_id": user_id,
            "connection_id": CONNECTION_ID,
            "logs": logs,
        }

        response = api.post("/ib-gateway-response", payload)
        if response and response.status_code == 200:
            logger.debug(f">>> Logs SENT successfully to Laravel! ({len(logs)} entries)")
        else:
            logger.error(f">>> Failed to send logs to Laravel")
            if response:
                logger.error(f">>> Status: {response.status_code}")
                logger.error(f">>> Response: {response.text}")

    def cancelManualTrades(self, *args, **kwargs):
        data = json.loads(args[0])
        trades = data.get("trades")

        async def _run():
            logger.info(">>> Cancel Manual Trade Event Received....")
            for trade in trades:
                (
                    account_id,
                    security_type,
                    symbol,
                    action,
                    quantity,
                    options,
                ) = trade.values()

                if type(options) == list:
                    options = {}

                order = ManualOrder(account_id, action, quantity, options).get()

                self.ib_client.ib.cancelOrder(order)

            await asyncio.sleep(5)
            self.syncTrades()
            self.syncAccounts()

        asyncio.run_coroutine_threadsafe(_run(), self.loop)

    def __repr__(self):

        text = f"""\n>>> Configuration:
        User id: {self.id}
        TWS user id: {self.tws_user_id}
        """

        return text
