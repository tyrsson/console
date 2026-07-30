# Overview

**Terminology note:** in this document, "the mezzio framework" / "mezzio/mezzio-tooling" refers to the ecosystem as consumed by projects bootstrapped from the official mezzio-skeleton — those projects are bound to whatever the current stable released versions of laminas/mezzio packages are. Webware projects are not based on the mezzio-skeleton; they're based on a separate "bleeding-edge" skeleton the author maintains, which intentionally runs ahead of the ecosystem — using newly released or, in some cases, dev versions of laminas/mezzio packages — so that new features are already built and tested by the time the stable framework/skeleton catches up to them.

The goal of this project is to provide replacements for a handful of critical mezzio/mezzio-tooling commands, not a full drop-in replacement, until mezzio-tooling itself is updated to support newer dependency versions (no timeline for that is known). The reason for this is that mezzio-tooling has several dependencies pinned to older package versions, which keeps it locked to the mezzio-skeleton's minimum PHP version — reasonable for stable-skeleton projects, but Webware components always use newer versions of PHP and their dependencies. In practice, this means Webware components currently cannot use mezzio-tooling at all, since installing mezzio/mezzio via Composer pulls in those older, pinned versions.

This project's Menu-driven TUI (see Architecture overview below) is also meant to eventually surface mezzio-tooling's own commands (via laminas-cli's container-backed command loader) alongside this project's replacements, giving a single unified menu instead of switching between tools. This integration should be built now, not deferred: mezzio/mezzio-tooling currently pin `laminas-servicemanager` `^3.x`, while this project depends on `^4.x`, so Composer can't resolve both into the same `composer.lock` today — but that's not a gating factor for writing the integration itself, only for installing/exercising it. Once mezzio-tooling's dependencies are updated to support `laminas-servicemanager` `^4.x` (and newer PHP versions generally), that constraint conflict goes away on its own and this already-built integration just works, with no further changes needed on this project's side. See [research.md](research.md) for the technical findings behind that integration, including this current constraint.

## Requirements

All commands that target dependencies of the framework should be in satellite packages so we are not dragging in major chunks of the framework when we only need commands for PhpDb. As an example, the commands for creating RequestHandlers will need many components of the framework as well as laminas-view. This section will grow as planning continues.

### Architecture overview

We will use Symfony Console as the base for the cli. Psl\Ansi and Psl\Terminal will be used to provide a TUI. The hope is that we can provide a Menu of Commands that can be selected and executed.
