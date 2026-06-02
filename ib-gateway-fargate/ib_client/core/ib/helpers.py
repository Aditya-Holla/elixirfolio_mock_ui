import re
from typing import List
from ib_insync import Trade
from ib_client.utils.Api import api
from ib_client.utils.Logger import logger


def getContractCode(key):
    codes = {"Stock": "STK", "Future": "FUT", "Option": "OPT", "Crypto": "CRYPTO"}

    return codes.get(key, key)


def getContractName(code):
    names = {"STK": "Stock", "FUT": "Future", "OPT": "Option", "CRYPTO": "Crypto"}

    return names.get(code, code)

def findMatchingTrade(account_id, contract, trades: List[Trade]):
    type = contract.get('type').upper()
    symbol = contract.get('symbol').upper()

    if type in ["STOCK", "CRYPTO"]:
        return next(
            (
                trade for trade in trades
                if getContractName(trade.contract.secType).upper() == type
                   and trade.contract.symbol.upper() == symbol
                   and trade.order.account == account_id
            ),
            None
        )

    if type == "OPTION":
        expiry_date = contract.get('expiry_date')
        multiplier = contract.get('multiplier')
        strike = contract.get('strike')
        right = contract.get('right')

        return next(
            (
                trade for trade in trades
                if getContractName(trade.contract.secType).upper() == type
                   and trade.contract.symbol.upper() == symbol
                   and trade.contract.lastTradeDateOrContractMonth == expiry_date
                   and trade.contract.strike == strike
                   and trade.contract.right == right
                   and trade.contract.multiplier == multiplier
            ),
            None
        )

def findMatchingPosition(contract, positions):
    type = contract.get('type').upper()
    symbol = contract.get('symbol').upper()

    if type in ["STOCK", "CRYPTO"]:
        return next(
            (
                position for position in positions
                if position.get('contract').get('type').upper() == type
                   and position.get('contract').get('symbol').upper() == symbol
            ),
            None
        )

    if type == "OPTION":
        expiry_date = contract.get('expiry_date')
        multiplier = contract.get('multiplier')
        strike = contract.get('strike')
        right = contract.get('right')

        return next(
            (
                position for position in positions
                if position.get('contract').get('type').upper() == type
                   and position.get('contract').get('symbol').upper() == symbol
                   and position.get('contract').get('expiry_date') == expiry_date
                   and position.get('contract').get('strike') == strike
                   and position.get('contract').get('right') == right
                   and position.get('contract').get('multiplier') == multiplier
            ),
            None
        )

def reportActivity(code, message, meta=None):
    response = api.post(
        "/interactive-broker-errors",
        {
            "code": code,
            "message": message,
            "meta": meta,
        },
    )

    if response and response.status_code == 200:
        logger.debug(f">>> Activity reported.")
    elif response:
        logger.error(f">>> Failed to report activity. Status: {response.status_code}")
    else:
        logger.debug(f">>> Could not report activity (API unavailable): {code} - {message}")

def getContractLabel(contract):
    try:
        type = contract.get("type")
        symbol = contract.get("symbol")
        exchange = contract.get("exchange")
        primary_exchange = contract.get("primary_exchange")
        right = contract.get("right")
        strike = contract.get("strike")
        expiry_date = contract.get("expiry_date")
        multiplier = contract.get("multiplier")

        labels = {
            "STOCK": f"{type} {symbol} {exchange} {primary_exchange}",
            "FUTURE": f"{type} {symbol} {exchange} {primary_exchange} {expiry_date} {multiplier}",
            "OPTION": f"{type} {symbol} {exchange} {primary_exchange} {right} {expiry_date} {strike} {multiplier}",
            "DEFAULT": f"{type} {symbol} {exchange} {primary_exchange} {right} {expiry_date} {strike} {multiplier}",
        }

        label = labels.get('DEFAULT')
        type = contract.get('type').upper()

        if type in labels:
            label = re.sub(' +', ' ', labels.get(type))

        return label
    except Exception as e:
        logger.error(f">>> Failed to build message for contract {contract} - {e}")
