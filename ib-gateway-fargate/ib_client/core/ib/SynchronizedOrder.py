from ib_insync import MarketOrder, Order, TagValue
from ib_client.core.ib.interfaces.IbOrder import IbOrder
from ib_client.core.trading.TradingAccount import TradingAccount
from ib_client.utils.Env import ALGO_TRADING_ENABLED


class SynchronizedOrder(IbOrder):
    def __init__(
        self, account: TradingAccount, calculated_position=None, current_position=None
    ):
        self.calculated_position = calculated_position
        self.current_position = current_position
        self.account = account
        self.quantity = self.calculateTradeQuantity()

    def getCalculatedPositionQuantity(self):
        quantity = 0

        if self.calculated_position is not None:
            quantity = self.calculated_position["quantity"]

        return quantity

    def getCurrentPositionQuantity(self):
        quantity = 0

        if self.current_position is not None:
            quantity = self.current_position["quantity"]

        return quantity

    def calculateTradeQuantity(self):
        calculated_quantity = self.getCalculatedPositionQuantity()
        current_position = self.getCurrentPositionQuantity()

        return int(calculated_quantity) - int(current_position)

    def isValid(self):
        return self.quantity != 0

    def getAction(self):
        return "BUY" if self.quantity > 0 else "SELL"

    def get(self) -> Order:
        return MarketOrder(
            action=self.getAction(),
            totalQuantity=abs(self.quantity),
            account=self.account.account_id,
            algoStrategy="Adaptive" if ALGO_TRADING_ENABLED else "",
            algoParams=(
                [TagValue("adaptivePriority", "Normal")] if ALGO_TRADING_ENABLED else []
            ),
        )

    def __repr__(self):
        return f"Action: {self.getAction()} | Calculated Quantity: {self.getCalculatedPositionQuantity()} | Current Quantity: {self.getCurrentPositionQuantity()}| Sync Quantity: {self.quantity} | Account: {self.account.account_id}"
