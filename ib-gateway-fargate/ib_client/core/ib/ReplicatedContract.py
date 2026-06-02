from ib_client.core.ib.interfaces.IbContract import IbContract


class ReplicatedContract(IbContract):
    def __init__(self, options):
        super().__init__(options)
