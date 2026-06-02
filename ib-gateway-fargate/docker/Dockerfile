ARG IB_GATEWAY_VERSION=1030.1u
ARG IBC_VERSION=3.21.1

#
# Setup Stage: install apps
#
# This is a dedicated stage so that download archives don't end up on
# production image and consume unnecessary space.
#

FROM ubuntu:22.04 as setup5

ARG IB_GATEWAY_VERSION
ARG IBC_VERSION

# Prepare system
RUN apt-get update -y \
  && apt-get install --no-install-recommends --yes curl ca-certificates unzip

WORKDIR /tmp/setup
COPY ./docker/checksums ./checksums

# Install IB Gateway
# Use this instead of "RUN curl .." to install a local file:
#COPY ibgateway-${IB_GATEWAY_VERSION}-standalone-linux-x64.sh .

COPY ./ib_gateway_standalone/ibgateway-${IB_GATEWAY_VERSION}-standalone-linux-x64.sh ./

RUN sha256sum --check ./checksums/ibgateway-${IB_GATEWAY_VERSION}-standalone-linux-x64.sh.sha256 \
  && chmod a+x ./ibgateway-${IB_GATEWAY_VERSION}-standalone-linux-x64.sh \
  && ./ibgateway-${IB_GATEWAY_VERSION}-standalone-linux-x64.sh -q -dir /root/Jts/ibgateway/${IB_GATEWAY_VERSION}
COPY ./docker/config/ibgateway/jts.ini /root/Jts/jts.ini
COPY ./docker/config/ibgateway/ibgateway.vmoptions /root/Jts/ibgateway/${IB_GATEWAY_VERSION}/

# Install IBC
RUN curl -sSL https://github.com/IbcAlpha/IBC/releases/download/${IBC_VERSION}/IBCLinux-${IBC_VERSION}.zip --output IBCLinux-${IBC_VERSION}.zip \
  && mkdir /root/ibc \
  && unzip ./IBCLinux-${IBC_VERSION}.zip -d /root/ibc \
  && chmod -R u+x /root/ibc/*.sh \
  && chmod -R u+x /root/ibc/scripts/*.sh
COPY ./docker/config/ibc/config-template.ini /root/ibc/config-template.ini

# Copy scripts
COPY ./docker/scripts /root/scripts

#
# Build Stage: build production image
#

FROM ubuntu:22.04

ARG IB_GATEWAY_VERSION
ARG IBC_VERSION
ARG APP_ENV
ARG POETRY_VERSION
ARG CLUEBOTS_USER_ID
ARG CLUEBOTS_GROUP_ID

# Prepare system
RUN apt-get update -y \
  && apt-get install --no-install-recommends --yes xvfb libgtk-3-0 libasound2 libxrender1 libxtst6 libxi6 libxext6 libx11-6 x11vnc \
    libnss3 libnss3-tools libnspr4 libgbm1 libgbm-dev \
    python3-pip python3-venv supervisor gosu curl \
  && groupadd --force -g $CLUEBOTS_GROUP_ID cluebots \
  && useradd -ms /bin/bash --no-user-group -g $CLUEBOTS_GROUP_ID -u $CLUEBOTS_USER_ID cluebots

RUN pip install coloredlogs

ENV TWS_MAJOR_VRSN=${IB_GATEWAY_VERSION} \
    TWS_PATH="/root/Jts" \
    IBC_PATH="/root/ibc" \
    IBC_INI="/root/ibc/config.ini" \
    TWOFA_TIMEOUT_ACTION="exit" \
    APP_ENV=${APP_ENV} \
    POETRY_VERSION=${POETRY_VERSION} \
    POETRY_HOME="/home/cluebots/.local" \
    POETRY_VERSION=${POETRY_VERSION} \
    POETRY_CACHE_DIR="/home/cluebots/.cache/pypoetry" \
    POETRY_CONFIG_DIR="/home/cluebots/.config/pypoetry" \
    PATH="${PATH}:/home/cluebots/.local/bin:/home/cluebots/bin:/home/cluebots/.local"

WORKDIR /home/cluebots/ib-gateway-fargate

COPY main.py ./
COPY requirements.txt ./

COPY ib_client ./ib_client
COPY ib_gateway_standalone ./ib_gateway_standalone

# Install Python dependencies
RUN pip install --no-cache-dir -r requirements.txt

# Fix permissions for cluebots user
RUN chown -R cluebots:cluebots /home/cluebots/ib-gateway-fargate && \
    chmod +x /home/cluebots/ib-gateway-fargate/main.py

USER cluebots

USER root

COPY --from=setup5 /root/ /root/
COPY --from=setup5 /usr/local/i4j_jres/ /usr/local/i4j_jres
COPY ./docker/start-container /usr/local/bin/start-container
COPY ./docker/supervisord.prod.conf /etc/supervisor/conf.d/supervisord.prod.conf

RUN chmod +x /usr/local/bin/start-container \
  && chmod a+x /root/scripts/*.sh

ENTRYPOINT ["start-container"]
