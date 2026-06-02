from typing import TYPE_CHECKING
from ib_client.utils.Logger import logger

if TYPE_CHECKING:
    from ib_client.core.IBClient import IBClient


class TradingAccount:
    def __init__(self, account_id):
        self.account_id = account_id
