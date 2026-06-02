from abc import ABCMeta, abstractmethod

from ib_insync import Contract
from ib_client.core.ib.helpers import getContractCode


class IbContract:
    def __init__(self, options):
        self.type = options.get("type")
        self.symbol = options.get("symbol")
        self.exchange = self.determineExchange(options.get("exchange"))
        self.multiplier = options.get("multiplier")
        self.expiry_date = options.get("expiry_date")
        self.strike = options.get("strike")
        self.right = self.determineRight(options.get("right"))
        self.primary_exchange = self.determinePrimaryExchange(
            options.get("primary_exchange")
        )

    def isValid(self):
        return self.symbol not in ["IBKR", "XEPRF", "PXBB", "ETH", "BTC"]

    def determineExchange(self, exchange):
        return "GLOBEX" if self.type == "Future" else "SMART"

    def determineRight(self, right):
        codes = {"PUT": "P", "CALL": "C"}

        return codes.get(right, right)

    def determinePrimaryExchange(self, primary_exchange):
        exchanges = {
            "SPXS": "ARCA",
            "CURE": "ARCA",
            "EMLC": "ARCA",
            "URNM": "ARCA",
            "COWZ": "BATS",
        }

        if self.symbol in exchanges:
            return exchanges[self.symbol]

        return primary_exchange if primary_exchange is not None else ""

    def get(self) -> Contract:
        if self.type == "Future":
            return Contract(
                secType=getContractCode(self.type),
                symbol=self.symbol,
                exchange=self.exchange,
                currency="USD",
                multiplier=self.multiplier,
                lastTradeDateOrContractMonth=self.expiry_date,
                primaryExchange=self.primary_exchange,
            )

        if self.type == "Option":
            return Contract(
                secType=getContractCode(self.type),
                symbol=self.symbol,
                exchange=self.exchange,
                currency="USD",
                multiplier=self.multiplier,
                lastTradeDateOrContractMonth=self.expiry_date,
                primaryExchange=self.primary_exchange,
                strike=self.strike,
                right=self.right,
            )

        if self.type == "Crypto":
            return Contract(
                secType=getContractCode(self.type),
                symbol=self.symbol,
                exchange=self.exchange,
                currency="USD",
                primaryExchange=self.primary_exchange,
            )

        return Contract(
            secType=getContractCode(self.type),
            symbol=self.symbol,
            exchange="SMART",
            currency="USD",
            primaryExchange=self.primary_exchange,
        )

    def get_details(self):
        return {
            "type": self.type,
            "symbol": self.symbol,
            "expiry_date": self.expiry_date,
            "multiplier": self.multiplier,
            "strike": self.strike,
            "right": self.right,
            "exchange": self.exchange,
            "primary_exchange": self.primary_exchange,
        }

    def __repr__(self):
        if self.type == "Future":
            return f"Type: {self.type} | Symbol: {self.symbol} | Exchange: {self.exchange} | Primary Exchange: {self.primary_exchange} | Multiplier: {self.multiplier} | Expiry: {self.expiry_date}"

        if self.type == "Option":
            return f"Type: {self.type} | Symbol: {self.symbol} | Exchange: {self.exchange} | Primary Exchange: {self.primary_exchange} | Right: {self.right} | Strike: {self.strike} | Multiplier: {self.multiplier} | Expiry: {self.expiry_date}"

        return f"Type: {self.type} | Symbol: {self.symbol} | Exchange: {self.exchange} | Primary Exchange: {self.primary_exchange}"
