#!/bin/bash

_execute() {
    echo "\$ $@"
    "$@"
}

alias ..='cd ..'
alias ...='cd ../..'

alias base='_execute pnpm --filter="@mystockdna/base" dev'
alias c:base='_execute pnpm --filter="@mystockdna/base" postinstall'
alias dev='_execute pnpm --filter="@mystockdna/$PROJECT_FOLDER" dev'
alias build='_execute pnpm --filter="@mystockdna/$PROJECT_FOLDER" build'
alias lint='_execute pnpm --filter="@mystockdna/$PROJECT_FOLDER" lint'
alias fix='_execute pnpm --filter="@mystockdna/$PROJECT_FOLDER" lint:fix'
