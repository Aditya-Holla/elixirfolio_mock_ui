from ib_client.core.ib.interfaces.IbContract import IbContract

class SynchronizedContract(IbContract):
    def __init__(self, options):
        super().__init__(options)

        if self.type != "Option":
            self.primary_exchange = options.get("exchange")
