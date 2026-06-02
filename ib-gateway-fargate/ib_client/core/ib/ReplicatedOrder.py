from ib_insync import MarketOrder, Order, TagValue
from ib_client.core.ib.interfaces.IbOrder import IbOrder
from ib_client.core.trading.TradingAccount import TradingAccount
from ib_client.utils.Env import ALGO_TRADING_ENABLED


class ReplicatedOrder(IbOrder):
    def __init__(self, account: TradingAccount, options, scaled_quantity):
        self.id = options.get("id")
        self.action = options.get("action")
        self.original_quantity = options.get("quantity")
        self.quantity = scaled_quantity
        self.account = account

    def get(self) -> Order:
        return MarketOrder(
            action=self.action,
            totalQuantity=self.quantity,
            account=self.account.account_id,
            algoStrategy="Adaptive" if ALGO_TRADING_ENABLED else "",
            algoParams=(
                [TagValue("adaptivePriority", "Normal")] if ALGO_TRADING_ENABLED else []
            ),
        )

    def __repr__(self):
        return f"Action: {self.action} | Original Quantity: {self.original_quantity} | Scaled Quantity: {self.quantity} | Account: {self.account.account_id}"
