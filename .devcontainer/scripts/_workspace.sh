#!/bin/sh

set -eu

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
DEVCONTAINER_DIR=$(CDPATH= cd -- "$SCRIPT_DIR/.." && pwd)
WORKSPACE_DIR=/workspaces/nadoswap

docker_exec_flags() {
    if [ -t 0 ] && [ -t 1 ]; then
        printf '%s\n' '-it'
        return
    fi

    printf '%s\n' '-i'
}

find_service_container() {
    docker ps \
        --filter "label=com.docker.compose.project.working_dir=$DEVCONTAINER_DIR" \
        --filter "label=com.docker.compose.service=$1" \
        --format '{{.ID}}' \
        | head -n 1
}

find_workspace_container() {
    find_service_container workspace
}

require_workspace_container() {
    container_id=$(find_workspace_container)

    if [ -z "$container_id" ]; then
        echo "nadoswap workspace container is not running. Start DevPod first." >&2
        exit 1
    fi

    printf '%s\n' "$container_id"
}

workspace_exec() {
    container_id=$(require_workspace_container)
    exec_flags=$(docker_exec_flags)

    docker exec "$exec_flags" "$container_id" /bin/sh -lc "cd $WORKSPACE_DIR && $1"
}

workspace_shell() {
    container_id=$(require_workspace_container)
    exec_flags=$(docker_exec_flags)

    docker exec "$exec_flags" "$container_id" /bin/sh
}
