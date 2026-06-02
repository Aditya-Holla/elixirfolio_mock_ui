from abc import ABCMeta, abstractmethod

from ib_insync import Order


class IbOrder:
    @abstractmethod
    def get(self) -> Order:
        raise NotImplementedError
