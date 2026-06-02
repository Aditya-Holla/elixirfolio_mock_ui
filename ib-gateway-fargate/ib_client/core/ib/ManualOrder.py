from ib_insync import MarketOrder, LimitOrder, Order, StopOrder, TagValue
from ib_client.core.ib.interfaces.IbOrder import IbOrder
from ib_client.utils.Env import ALGO_TRADING_ENABLED


class ManualOrder(IbOrder):
    def __init__(self, account_id, action, quantity, options):
        self.account_id = account_id
        self.action = action
        self.quantity = quantity
        self.limit_price = options.get("limit_price")
        self.stop_price = options.get("stop_price")
        self.orderId = options.get("order_id")
        self.permId = options.get("perm_id")
        self.clientId = options.get("client_id")

    def get(self) -> Order:
        if self.stop_price is not None and self.stop_price != 0:
            return StopOrder(
                action=self.action,
                totalQuantity=self.quantity,
                account=self.account_id,
                stopPrice=self.stop_price,
                orderId=self.orderId,
                permId=self.permId,
                clientId=self.clientId,
            )

        if self.limit_price is not None and self.limit_price != 0:
            return LimitOrder(
                action=self.action,
                totalQuantity=self.quantity,
                account=self.account_id,
                lmtPrice=self.limit_price,
                orderId=self.orderId,
                permId=self.permId,
                clientId=self.clientId,
            )

        return MarketOrder(
            action=self.action,
            totalQuantity=self.quantity,
            account=self.account_id,
            orderId=self.orderId,
            permId=self.permId,
            clientId=self.clientId,
            algoStrategy="Adaptive" if ALGO_TRADING_ENABLED else "",
            algoParams=(
                [TagValue("adaptivePriority", "Normal")] if ALGO_TRADING_ENABLED else []
            ),
        )

    def __repr__(self):
        return f"Action: {self.action} | Quantity: {self.quantity} | Account: {self.account_id}"
