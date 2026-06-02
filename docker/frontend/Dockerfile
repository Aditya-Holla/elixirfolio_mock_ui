FROM ubuntu:22.04

LABEL maintainer="Saurabh Kharivale"

ARG WWW_USER
ARG WWW_USER_ID
ARG WWW_GROUP_ID
ARG NODE_VERSION=22

WORKDIR /var/www/html

ENV DEBIAN_FRONTEND noninteractive
ENV TZ=UTC

RUN echo "Acquire::http::Pipeline-Depth 0;" > /etc/apt/apt.conf.d/99custom && \
    echo "Acquire::http::No-Cache true;" >> /etc/apt/apt.conf.d/99custom && \
    echo "Acquire::BrokenProxy    true;" >> /etc/apt/apt.conf.d/99custom

RUN apt-get update && apt-get upgrade -y \
    && apt-get install -y curl supervisor gosu git wget \
    && curl -sL https://deb.nodesource.com/setup_$NODE_VERSION.x | bash - \
    && apt-get install -y nodejs \
    && apt-get -y autoremove \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*

COPY ./.bashrc /home/$WWW_USER/.bashrc
COPY ./.bash_aliases /home/$WWW_USER/.bash_aliases
COPY ./start-container /usr/local/bin/start-container
COPY ./supervisord.dev.conf /etc/supervisor/conf.d/supervisord.dev.conf
COPY ./supervisord.prod.conf /etc/supervisor/conf.d/supervisord.prod.conf

RUN groupadd --force -g $WWW_GROUP_ID $WWW_USER \
    && useradd -ms /bin/bash --no-user-group -g $WWW_GROUP_ID -u $WWW_USER_ID $WWW_USER \
    && chown -R $WWW_USER_ID:$WWW_GROUP_ID /home/$WWW_USER \
    && chmod +x /usr/local/bin/start-container \
    && sed -i "s/<WWW_USER>/$WWW_USER/g" "/etc/supervisor/conf.d/supervisord.prod.conf"

USER $WWW_USER

RUN wget -qO- https://get.pnpm.io/install.sh | ENV="$HOME/.bashrc" SHELL="$(which bash)" bash -

USER root

ENTRYPOINT ["start-container"]

EXPOSE 3000
