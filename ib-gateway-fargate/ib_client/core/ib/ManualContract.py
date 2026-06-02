from ib_client.core.ib.interfaces.IbContract import IbContract


class ManualContract(IbContract):
    def __init__(self, security_type, symbol, options):
        super().__init__(options)
        self.symbol = symbol
        self.type = security_type
