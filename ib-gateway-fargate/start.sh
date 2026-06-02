#!/bin/bash
set -e

echo "Starting IB Gateway Fargate Container..."
echo "User ID: $USER_ID"
echo "Task ID: $TASK_ID"
echo "Idle Timeout: ${IDLE_TIMEOUT:-60}s"

# Decrypt IB credentials (passed as environment variable)
if [ -n "$IB_CREDENTIALS_ENCRYPTED" ]; then
    # Decode base64
    CREDENTIALS=$(echo "$IB_CREDENTIALS_ENCRYPTED" | base64 -d)
    IB_USERNAME=$(echo "$CREDENTIALS" | cut -d: -f1)
    IB_PASSWORD=$(echo "$CREDENTIALS" | cut -d: -f2)

    echo "IB Username: $IB_USERNAME"
fi

# Configure IBC (IB Controller) with credentials
cat > /opt/ibc/config.ini <<EOF
IbLoginId=${IB_USERNAME}
IbPassword=${IB_PASSWORD}
TradingMode=paper
ForceTwsApiPort=4002
ReadOnlyLogin=no
AcceptIncomingConnectionAction=accept
IbAutoClosedown=no
EOF

# Start Xvfb (Virtual Display)
echo "Starting Xvfb..."
Xvfb :1 -screen 0 1024x768x24 &
export DISPLAY=:1

# Start IB Gateway (this would start if installed)
# echo "Starting IB Gateway..."
# /opt/ibc/ibcstart.sh /opt/ib-gateway &

# Wait for IB Gateway to be ready
# sleep 60

# Start WebSocket client with idle monitor
echo "Starting WebSocket client..."
cd /opt/ib-client
python3 client.py \
    --user-id "$USER_ID" \
    --session-token "$SESSION_TOKEN" \
    --laravel-url "$LARAVEL_WS_URL" \
    --idle-timeout "${IDLE_TIMEOUT:-60}" \
    --task-id "$TASK_ID" &

# Keep container alive
wait
