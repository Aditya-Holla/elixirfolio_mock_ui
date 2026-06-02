from ib_insync import *
from ib_client.core.ib.helpers import getContractName
from ib_client.core.ib.interfaces.IbContract import IbContract
from ib_client.core.ib.interfaces.IbOrder import IbOrder
from ib_client.core.trading.TradingAccount import TradingAccount
from ib_client.utils.Logger import logger


class IBClient:
    def __init__(self, port, clientId=0):
        self.ib = IB()
        self.port = port
        self.clientId = clientId

    def connect(self):
        self.ib.connect("127.0.0.1", self.port, self.clientId)

    def disconnect(self):
        self.ib.disconnect()

    def setEvents(self, events=None):
        if events is not None:
            for event, callback in events.items():
                if event == "errorEvent":
                    self.ib.errorEvent += callback

                if event == "orderStatusEvent":
                    self.ib.orderStatusEvent += callback

                if event == "connectedEvent":
                    self.ib.connectedEvent += callback

                if event == "disconnectedEvent":
                    self.ib.disconnectedEvent += callback

    def run(self):
        self.ib.run()

    def sleep(self, seconds):
        self.ib.sleep(seconds)

    def isConnected(self):
        return self.ib.isConnected()

    def isReady(self):
        return self.ib.client.isReady()

    def connectionStats(self):
        return self.ib.client.connectionStats()

    async def getAccountSummary(self, accountId=""):
        summary = []

        for item in await self.ib.accountSummaryAsync(accountId):
            summary.append(
                {
                    "account_id": item.account,
                    "tag": item.tag,
                    "value": item.value,
                    "currency": item.currency,
                    "modelCode": item.modelCode,
                }
            )

        return summary

    def placeOrder(self, contract: IbContract, order: IbOrder):
        if not order.account.account_id.startswith("D"):
            logger.info(">>> Not allowed to trade.")
            return

        logger.debug(
            f""">>> Compiled Order:
        {contract}
        {order}"""
        )

        contract = contract.get()
        order = order.get()

        logger.debug(
            f""">>> Placing Order:
        {contract}
        {order}
        """
        )

        return self.ib.placeOrder(contract, order)

    def getTrades(self):
        trades = []
        for trade in self.ib.trades():
            logs = []
            initiated_at = None
            completed_at = None

            for log in trade.log:
                year = log.time.year
                month = f"{log.time.month:02}"
                day = f"{log.time.day:02}"
                hour = f"{log.time.hour:02}"
                minute = f"{log.time.minute:02}"
                second = f"{log.time.second:02}"
                microsecond = log.time.microsecond

                date = f"{year}-{month}-{day}"
                time = f"{hour}:{minute}:{second}.{microsecond}"
                logs.append(
                    {
                        "time": f"{date} {time}",
                        "status": log.status,
                        "message": log.message,
                        "error_code": log.errorCode,
                    }
                )

            if len(logs) > 0:
                initiated_at = logs[0]["time"]
                completed_at = logs[-1]["time"]

            trades.append(
                {
                    "contract": {
                        "id": trade.contract.conId,
                        "type": getContractName(trade.contract.secType),
                        "symbol": trade.contract.symbol,
                        "exchange": trade.contract.exchange,
                        "currency": trade.contract.currency,
                        "local_symbol": trade.contract.localSymbol,
                        "trading_class": trade.contract.tradingClass,
                        "expiry_date": trade.contract.lastTradeDateOrContractMonth,
                        "multiplier": trade.contract.multiplier,
                        "primary_exchange": trade.contract.primaryExchange,
                        "strike": trade.contract.strike,
                        "right": trade.contract.right,
                    },
                    "order": {
                        "id": trade.orderStatus.orderId,
                        "account_id": trade.order.account,
                        "action": trade.order.action,
                        "type": trade.order.orderType,
                        "time_in_force": trade.order.tif,
                        "one_cancel_all": trade.order.ocaType,
                        "clearing_intent": trade.order.clearingIntent,
                        "cash_quantity": trade.order.cashQty,
                        "filled_quantity": trade.order.filledQuantity,
                        "total_quantity": trade.order.totalQuantity,
                        "status": trade.orderStatus.status,
                        "perm_id": trade.orderStatus.permId,
                        "client_id": trade.orderStatus.clientId,
                        "limit_price": trade.order.lmtPrice,
                        "stop_price": trade.order.auxPrice,
                    },
                    "logs": logs,
                    "initiated_at": initiated_at,
                    "completed_at": completed_at,
                }
            )

        return trades

    def getOpenOrders(self, account):
        orders = []
        for order in self.ib.openOrders():
            if order.account == account.account_id:
                orders.append(
                    {
                        "id": order.orderId,
                        "action": order.action,
                        "quantity": order.totalQuantity,
                        "account_id": order.account,
                    }
                )

        return orders

    def getOrders(self, account):
        orders = []
        for order in self.ib.orders():
            logger.debug(order)

        return orders

    def getOpenTrades(self):
        trades = []

        for trade in self.ib.openTrades():
            if trade.isActive():
                trades.append(trade)

        return trades

    def get_positions(self, account):
        """
        Get positions for a specific account.

        Args:
            account: Account object with account_id attribute
        """
        positions = []

        for position in self.ib.positions(account.account_id):
            positions.append(
                {
                    "account_id": position.account,
                    "contract": {
                        "id": position.contract.conId,
                        "type": getContractName(position.contract.secType),
                        "symbol": position.contract.symbol,
                        "exchange": position.contract.exchange,
                        "currency": position.contract.currency,
                        "local_symbol": position.contract.localSymbol,
                        "trading_class": position.contract.tradingClass,
                        "expiry_date": position.contract.lastTradeDateOrContractMonth,
                        "multiplier": position.contract.multiplier,
                        "primary_exchange": position.contract.primaryExchange,
                        "strike": position.contract.strike,
                        "right": position.contract.right,
                    },
                    "quantity": position.position,
                    "average_cost": position.avgCost,
                }
            )

        return positions
