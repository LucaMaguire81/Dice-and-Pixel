#!/usr/bin/env bash
# -----------------------------------------------------------------------------
# LBAW Laravel Image Build & Upload Script
#
# Purpose:
#   - Builds a multi-architecture Docker image (amd64 + arm64)
#   - Pushes the image to GitLab’s Container Registry
#
# Usage:
#   1. Connect to the FEUP network/VPN (the registry is not public)
#   2. Make sure you are logged in: docker login gitlab.up.pt:5050
#   3. Run: ./upload_image.sh [tag]   (tag defaults to "latest")
#
# Notes:
#   - Fails immediately on errors (set -euo pipefail)
#   - Uses ./Dockerfile to define the build
#   - Requires Docker Buildx to be enabled
#   - No Composer or Artisan steps run on your machine:
#     PHP dependencies are installed inside the image (see Dockerfile),
#     so your local vendor/ folder is not copied.
#     Laravel caches are not copied into the image (see .dockerignore);
#     the container builds them on startup (see docker_run.sh).
# -----------------------------------------------------------------------------

# Stop execution if a step fails
set -euo pipefail

# Dice & Pixel container image (LBAW 2026/27, group 2644)
IMAGE_NAME=gitlab.up.pt:5050/lbaw/lbaw2627/lbaw2644
TAG="${1:-latest}"

# The GitLab Container Registry (port 5050) is only reachable from the FEUP
# network or VPN. Fail with a clear message instead of a long timeout.
REGISTRY_HOST="${IMAGE_NAME%%/*}"     # gitlab.up.pt:5050
REGISTRY_ADDR="${REGISTRY_HOST%:*}"   # gitlab.up.pt
REGISTRY_PORT="${REGISTRY_HOST##*:}"  # 5050
if ! timeout 5 bash -c "exec 3<>/dev/tcp/${REGISTRY_ADDR}/${REGISTRY_PORT}" 2>/dev/null; then
  echo "Cannot reach ${REGISTRY_HOST}." >&2
  echo "The registry is only available from the FEUP network or VPN." >&2
  exit 1
fi

# Build & push image
docker buildx build \
  --platform linux/amd64,linux/arm64 \
  --pull \
  --push \
  -t "${IMAGE_NAME}:${TAG}" \
  .
