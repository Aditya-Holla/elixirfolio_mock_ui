#!/usr/bin/env python3
"""
IB Gateway Client Main Entry Point
Connects to IB Gateway and coordinates with Laravel via Reverb WebSocket
"""

import asyncio
import sys
from ib_client.core.IBClient import IBClient
from ib_client.core.IBUser import IBUser
from ib_client.core.ConnectionManager import ConnectionManager
from ib_client.utils.WebSocket import WebSocket
from ib_client.utils.Logger import logger
from ib_client.utils.Env import TRADING_MODE

def main():
    """Main entry point for IB Gateway client"""
    try:
        logger.info("\n" + "=" * 80)
        logger.info(">>> Starting IB Gateway Client with Reverb WebSocket")
        logger.info("=" * 80 + "\n")

        # IB Gateway API port is always 4000 (set via OverrideTwsApiPort in IBC config)
        # TRADING_MODE only controls which IB account to log into, not the port
        port = 4000
        client_id = 0

        logger.info(f">>> Trading Mode: {TRADING_MODE}")
        logger.info(f">>> IB Gateway Port: {port}")
        logger.info(f">>> Client ID: {client_id}\n")

        # Create event loop for async operations
        loop = asyncio.new_event_loop()
        asyncio.set_event_loop(loop)

        # Initialize IB Client
        logger.info(">>> Initializing IB Client...")
        ib_client = IBClient(port=port, clientId=client_id)

        # Initialize IB User
        logger.info(">>> Initializing IB User...")
        ib_user = IBUser(ib_client=ib_client, loop=loop)

        # Initialize WebSocket
        logger.info(">>> Initializing WebSocket client...")
        websocket = WebSocket()

        # Initialize Connection Manager
        logger.info(">>> Initializing Connection Manager...")
        connection_manager = ConnectionManager(
            ib_client=ib_client,
            ib_user=ib_user,
            websocket=websocket
        )

        # Connect to IB Gateway
        logger.info("\n>>> Connecting to IB Gateway...\n")
        connection_manager.connect()

        # Start the IB client event loop
        logger.info("\n>>> Starting IB Client event loop...\n")
        ib_client.run()

    except KeyboardInterrupt:
        logger.info("\n>>> Received interrupt signal. Shutting down gracefully...")
        sys.exit(0)
    except Exception as e:
        logger.error(f"\n>>> Fatal error in main: {e}")
        import traceback
        logger.error(traceback.format_exc())
        sys.exit(1)




if __name__ == "__main__":
    main()
