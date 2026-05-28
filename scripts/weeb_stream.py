#!/usr/bin/env python3
"""Bridge for Yomu → weeb-cli Python SDK (JSON stdout)."""
from __future__ import annotations

import json
import sys


def emit(payload) -> None:
    print(json.dumps(payload))
    sys.exit(0)


def fail() -> None:
    emit(None)


def main() -> None:
    if len(sys.argv) < 4 or sys.argv[1] != "stream":
        fail()

    title = sys.argv[2]
    episode_number = int(sys.argv[3])
    provider = sys.argv[4] if len(sys.argv) > 4 else "hianime"

    try:
        from weeb_cli import WeebSDK
    except ImportError:
        fail()

    sdk = WeebSDK(default_provider=provider)
    results = sdk.search(title)
    if not results:
        fail()

    anime = results[0]
    anime_id = getattr(anime, "id", None) or (anime.get("id") if isinstance(anime, dict) else None)
    if not anime_id:
        fail()

    episodes = sdk.get_episodes(str(anime_id), season=1)
    if not episodes:
        fail()

    episode_id = None
    for ep in episodes:
        num = getattr(ep, "episode", None) or getattr(ep, "number", None)
        if num is None and isinstance(ep, dict):
            num = ep.get("episode") or ep.get("number")
        if int(num or 0) == episode_number:
            episode_id = getattr(ep, "id", None) or (ep.get("id") if isinstance(ep, dict) else None)
            break

    if episode_id is None and len(episodes) >= episode_number:
        target = episodes[episode_number - 1]
        episode_id = getattr(target, "id", None) or (target.get("id") if isinstance(target, dict) else None)

    if not episode_id:
        fail()

    streams = sdk.get_streams(str(anime_id), episode_id=str(episode_id))
    if not streams:
        fail()

    sources = getattr(streams, "sources", None) or (streams.get("sources") if isinstance(streams, dict) else streams)
    if not isinstance(sources, list):
        fail()

    mp4 = None
    m3u8 = None
    for source in sources:
        if isinstance(source, dict):
            url = source.get("url") or source.get("link") or source.get("file")
            kind = str(source.get("type") or source.get("quality") or "").lower()
        else:
            url = getattr(source, "url", None) or getattr(source, "link", None)
            kind = str(getattr(source, "type", "") or "").lower()
        if not url:
            continue
        if ".m3u8" in str(url) or "m3u8" in kind or "hls" in kind:
            m3u8 = m3u8 or str(url)
        else:
            mp4 = mp4 or str(url)

    stream_url = mp4 or m3u8
    if not stream_url:
        fail()

    emit(
        {
            "stream_url": stream_url,
            "is_m3u8": mp4 is None and m3u8 is not None,
            "headers": {},
            "provider": "weeb-cli",
        }
    )


if __name__ == "__main__":
    main()
