# Changelog

## [0.1.0](https://github.com/getmilpa/live/compare/v0.29.2...v0.1.0) (2026-12-18)


### ⚠ BREAKING CHANGES

* **support:** use the Clock primitive from milpa/core, drop the local copy ([#32](https://github.com/getmilpa/live/issues/32))

### Features

* a component action declares what it is FOR, not only its payload ([#42](https://github.com/getmilpa/live/issues/42)) ([59219b4](https://github.com/getmilpa/live/commit/59219b4825739d922db1f648262cf7b8ac8c0fe8))
* a component declares its messages, and the house's own words stop being Spanish ([#52](https://github.com/getmilpa/live/issues/52)) ([0bd4027](https://github.com/getmilpa/live/commit/0bd40273adaf9e1c1fcac456ea8bfba031884679))
* a component declares its own presentation ([#50](https://github.com/getmilpa/live/issues/50)) ([ba087d7](https://github.com/getmilpa/live/commit/ba087d71ff02a77fd0744afd83d0720953d23f42))
* a host can declare the components it brings ([#40](https://github.com/getmilpa/live/issues/40)) ([4d8c993](https://github.com/getmilpa/live/commit/4d8c993d6eeea0916c63f0420c2d13238a55dc67))
* add Dynamic UI v2 primitives, value formatters, bounded predicates, safe URLs, and WCAG-verified theme morphing ([#68](https://github.com/getmilpa/live/issues/68)) ([635bb93](https://github.com/getmilpa/live/commit/635bb93b04735d22b58f41da3c5cdc6d582f3d1f))
* align SafeThemeMorph and primitives with @milpa/design 0.10.0 ([#70](https://github.com/getmilpa/live/issues/70)) ([4f07f1a](https://github.com/getmilpa/live/commit/4f07f1a13155b1c74b455acdc8f6115ede2dc10e))
* an action can name the operation it delegates to ([#44](https://github.com/getmilpa/live/issues/44)) ([9fc4d06](https://github.com/getmilpa/live/commit/9fc4d06785880b2ba4c0a1f2f0a09304bc936235))
* **components:** a closed declarative StateMachine component over the live wire ([#12](https://github.com/getmilpa/live/issues/12)) ([50b79db](https://github.com/getmilpa/live/commit/50b79db522931232bddbac5d29a7c65beacc775d))
* **components:** a state can declare onEnter effects (v1 state-enter entry actions) ([#26](https://github.com/getmilpa/live/issues/26)) ([3eda9fc](https://github.com/getmilpa/live/commit/3eda9fc9a272598c6db80c49fa4c68c80009c94d))
* **components:** a state can declare onExit effects — the full lifecycle in order ([#28](https://github.com/getmilpa/live/issues/28)) ([79243fc](https://github.com/getmilpa/live/commit/79243fcf388f5832b590907dc8a10678663e137a))
* **components:** a StateMachine can be defined by props, not just baked into the class ([#16](https://github.com/getmilpa/live/issues/16)) ([ee8eee5](https://github.com/getmilpa/live/commit/ee8eee5001f366a813ebbd89533b9d6fbe11a85d))
* **components:** a StateMachine transition can carry a declared guard (v1 Condition) ([#20](https://github.com/getmilpa/live/issues/20)) ([68c3133](https://github.com/getmilpa/live/commit/68c3133902114954e09dc386cc70973d9832151b))
* **components:** compound transition guards (all/any/not), still data not code ([#22](https://github.com/getmilpa/live/issues/22)) ([c658da3](https://github.com/getmilpa/live/commit/c658da327436084f5ad1ca2cafa72c8726f656e0))
* **components:** guard leaves can read v1 Refs (dot-path) and compare field-to-field via valueRef ([#24](https://github.com/getmilpa/live/issues/24)) ([aef2517](https://github.com/getmilpa/live/commit/aef25172b99ecedeb017c7de635c466ecbf643e8))
* **components:** StateMachine transitions fire allow-listed effects (data, not code) ([#14](https://github.com/getmilpa/live/issues/14)) ([abf3640](https://github.com/getmilpa/live/commit/abf36403111285a4eec0f204ac128f4bbd686860))
* **components:** StateMachine's `fire` action is scoped per-event (scopeBy: event) ([#18](https://github.com/getmilpa/live/issues/18)) ([c534573](https://github.com/getmilpa/live/commit/c534573b1d60b1b3981fb1eb1b02f4938c709053))
* **components:** the StateMachine accepts the canonical array+Action form and forks on guards ([#34](https://github.com/getmilpa/live/issues/34)) ([c7e9988](https://github.com/getmilpa/live/commit/c7e998895863e16829854cb2f39e5d3658b9ad39))
* **live:** extract PropNormalizer, validate required fields on blur, sort keys with SORT_STRING, and deprecate MilpaCore ([#66](https://github.com/getmilpa/live/issues/66)) ([5f0033a](https://github.com/getmilpa/live/commit/5f0033a2308c4affb8c4b3826136cc32007a72b6))
* **live:** implement MetricCard set-value, ActionOperationInvoker contract, and data-table selection i18n ([#64](https://github.com/getmilpa/live/issues/64)) ([2c8d32b](https://github.com/getmilpa/live/commit/2c8d32bef8ced1148cc1f4599ac79d33c19530d0))
* milpa/live initial public release ([96e4c6e](https://github.com/getmilpa/live/commit/96e4c6e8b8d15555331941ba8520b9ce0132339f))
* publicar Milpa\Live\Schema — de esquema JSON a formulario tipado ([ae400d3](https://github.com/getmilpa/live/commit/ae400d32cd479abcd7c031cb5c1db51a683129fc))
* ship the conformance every surface renderer must answer ([d92b4b8](https://github.com/getmilpa/live/commit/d92b4b8707186dc91cde2130f9f374a93622d1c3))
* **support:** a Clock primitive (SystemClock/FixedClock) and a deterministic `stamp` effect ([#30](https://github.com/getmilpa/live/issues/30)) ([6ccc138](https://github.com/getmilpa/live/commit/6ccc138e904532c7d0c682c2985042b67d3cfb0a))
* the emitter declares every event it dispatches, once per dispatcher ([#46](https://github.com/getmilpa/live/issues/46)) ([b616677](https://github.com/getmilpa/live/commit/b616677edde55d0b8be34c507360a361e8676e0e))
* the falsifier for a candidate law, written before its verdict ([f826ca9](https://github.com/getmilpa/live/commit/f826ca99189071c38d4404503f616f8fb5668d5d))
* the manifest names the holder of this package's events ([#48](https://github.com/getmilpa/live/issues/48)) ([7b98e2a](https://github.com/getmilpa/live/commit/7b98e2afd3ed914b53c0c5fec5c1abdd917dbc82))
* **views:** the declared-view contract — client assets a renderer declares, a composite registry with named conflicts ([#37](https://github.com/getmilpa/live/issues/37)) ([7fdb343](https://github.com/getmilpa/live/commit/7fdb34325344659d59f70a67a53d4d206ab9aa4a))


### Bug Fixes

* **contracts:** declare what the renderers read ([#54](https://github.com/getmilpa/live/issues/54)) ([c1de6d9](https://github.com/getmilpa/live/commit/c1de6d9091fe19c30f97e8dc9016955221f7af1f))
* **deps:** el pin de milpa/core acepta la linea 0.7 ([ffab11c](https://github.com/getmilpa/live/commit/ffab11cc5e0870262860e76c13b3db64c882d8b4))
* enforce JSON Schema formats in SchemaFormParser/FormBinder and support currency minorUnits ([#72](https://github.com/getmilpa/live/issues/72)) ([6a170be](https://github.com/getmilpa/live/commit/6a170be98d5f76727d1bc0788941c78db5080837))
* keep UTF-8 formatting available without native mbstring ([#74](https://github.com/getmilpa/live/issues/74)) ([095e2e0](https://github.com/getmilpa/live/commit/095e2e031acb21c7b276137c47479bdb9c7238cc))
* receive milpa/core 0.6 — pin bump ([1ffc933](https://github.com/getmilpa/live/commit/1ffc93394e7d8f73d7a66e840f04c72f87c6285f))


### Miscellaneous Chores

* release 0.1.0 ([0c3fbbd](https://github.com/getmilpa/live/commit/0c3fbbdf6c0d1132f5aa978a3c2963121b46bc11))


### Code Refactoring

* **support:** use the Clock primitive from milpa/core, drop the local copy ([#32](https://github.com/getmilpa/live/issues/32)) ([a125b36](https://github.com/getmilpa/live/commit/a125b368256faa3b5ca326e1ec31e39bd2d9b3e3))

## [0.29.2](https://github.com/getmilpa/live/compare/v0.29.1...v0.29.2) (2026-12-18)

### Bug Fixes

* Require `symfony/polyfill-mbstring` in production so `ValueFormatter` can change case and truncate UTF-8 text without native mbstring.

## [0.29.1](https://github.com/getmilpa/live/compare/v0.29.0...v0.29.1) (2026-12-17)

### Bug Fixes

* Enforce JSON Schema formats for email addresses, dates, timestamps, URIs and UUIDs in `SchemaFormParser` and `FormBinder`. Support opt-in `minorUnits` and `divisor` scaling in `ValueFormatter::formatCurrency()`. ([#72](https://github.com/getmilpa/live/pull/72))

## [0.29.0](https://github.com/getmilpa/live/compare/v0.28.0...v0.29.0) (2026-12-16)


### Features

* align SafeThemeMorph and primitives with @milpa/design 0.10.0 ([#70](https://github.com/getmilpa/live/issues/70)) ([4f07f1a](https://github.com/getmilpa/live/commit/4f07f1a13155b1c74b455acdc8f6115ede2dc10e))

## [0.28.0](https://github.com/getmilpa/live/compare/v0.27.0...v0.28.0) (2026-12-16)


### Features

* add Dynamic UI v2 primitives, value formatters, bounded predicates, safe URLs, and WCAG-verified theme morphing ([#68](https://github.com/getmilpa/live/issues/68)) ([635bb93](https://github.com/getmilpa/live/commit/635bb93b04735d22b58f41da3c5cdc6d582f3d1f))

## [0.27.0](https://github.com/getmilpa/live/compare/v0.26.0...v0.27.0) (2026-12-16)


### Features

* **live:** extract PropNormalizer, validate required fields on blur, sort keys with SORT_STRING, and deprecate MilpaCore ([#66](https://github.com/getmilpa/live/issues/66)) ([5f0033a](https://github.com/getmilpa/live/commit/5f0033a2308c4affb8c4b3826136cc32007a72b6))

## [0.26.0](https://github.com/getmilpa/live/compare/v0.25.1...v0.26.0) (2026-12-16)


### Features

* **live:** implement MetricCard set-value, ActionOperationInvoker contract, and data-table selection i18n ([#64](https://github.com/getmilpa/live/issues/64)) ([2c8d32b](https://github.com/getmilpa/live/commit/2c8d32bef8ced1148cc1f4599ac79d33c19530d0))

## [0.25.1](https://github.com/getmilpa/live/compare/v0.25.0...v0.25.1) (2026-09-26)


### Bug Fixes

* **contracts:** declare what the renderers read ([#54](https://github.com/getmilpa/live/issues/54)) ([c1de6d9](https://github.com/getmilpa/live/commit/c1de6d9091fe19c30f97e8dc9016955221f7af1f))

## [0.25.0](https://github.com/getmilpa/live/compare/v0.24.0...v0.25.0) (2026-09-09)


### Features

* a component declares its messages, and the house's own words stop being Spanish ([#52](https://github.com/getmilpa/live/issues/52)) ([0bd4027](https://github.com/getmilpa/live/commit/0bd40273adaf9e1c1fcac456ea8bfba031884679))

## [0.24.0](https://github.com/getmilpa/live/compare/v0.23.0...v0.24.0) (2026-09-09)


### Features

* a component declares its own presentation ([#50](https://github.com/getmilpa/live/issues/50)) ([ba087d7](https://github.com/getmilpa/live/commit/ba087d71ff02a77fd0744afd83d0720953d23f42))

## [0.23.0](https://github.com/getmilpa/live/compare/v0.22.0...v0.23.0) (2026-09-08)


### Features

* the manifest names the holder of this package's events ([#48](https://github.com/getmilpa/live/issues/48)) ([7b98e2a](https://github.com/getmilpa/live/commit/7b98e2afd3ed914b53c0c5fec5c1abdd917dbc82))

## [0.22.0](https://github.com/getmilpa/live/compare/v0.21.0...v0.22.0) (2026-09-08)


### Features

* the emitter declares every event it dispatches, once per dispatcher ([#46](https://github.com/getmilpa/live/issues/46)) ([b616677](https://github.com/getmilpa/live/commit/b616677edde55d0b8be34c507360a361e8676e0e))

## [0.21.0](https://github.com/getmilpa/live/compare/v0.20.0...v0.21.0) (2026-09-07)


### Features

* an action can name the operation it delegates to ([#44](https://github.com/getmilpa/live/issues/44)) ([9fc4d06](https://github.com/getmilpa/live/commit/9fc4d06785880b2ba4c0a1f2f0a09304bc936235))

## [0.20.0](https://github.com/getmilpa/live/compare/v0.19.0...v0.20.0) (2026-09-07)


### Features

* a component action declares what it is FOR, not only its payload ([#42](https://github.com/getmilpa/live/issues/42)) ([59219b4](https://github.com/getmilpa/live/commit/59219b4825739d922db1f648262cf7b8ac8c0fe8))

## [0.19.0](https://github.com/getmilpa/live/compare/v0.18.0...v0.19.0) (2026-09-06)


### Features

* a host can declare the components it brings ([#40](https://github.com/getmilpa/live/issues/40)) ([4d8c993](https://github.com/getmilpa/live/commit/4d8c993d6eeea0916c63f0420c2d13238a55dc67))

## [0.18.0](https://github.com/getmilpa/live/compare/v0.17.0...v0.18.0) (2026-09-05)


### Features

* **views:** the declared-view contract — client assets a renderer declares, a composite registry with named conflicts ([#37](https://github.com/getmilpa/live/issues/37)) ([7fdb343](https://github.com/getmilpa/live/commit/7fdb34325344659d59f70a67a53d4d206ab9aa4a))

## [0.17.0](https://github.com/getmilpa/live/compare/v0.16.0...v0.17.0) (2026-08-27)


### Features

* **components:** the StateMachine accepts the canonical array+Action form and forks on guards ([#34](https://github.com/getmilpa/live/issues/34)) ([c7e9988](https://github.com/getmilpa/live/commit/c7e998895863e16829854cb2f39e5d3658b9ad39))

## [0.16.0](https://github.com/getmilpa/live/compare/v0.15.0...v0.16.0) (2026-08-27)


### ⚠ BREAKING CHANGES

* **support:** use the Clock primitive from milpa/core, drop the local copy ([#32](https://github.com/getmilpa/live/issues/32))

### Code Refactoring

* **support:** use the Clock primitive from milpa/core, drop the local copy ([#32](https://github.com/getmilpa/live/issues/32)) ([a125b36](https://github.com/getmilpa/live/commit/a125b368256faa3b5ca326e1ec31e39bd2d9b3e3))

## [0.15.0](https://github.com/getmilpa/live/compare/v0.14.0...v0.15.0) (2026-08-27)


### Features

* **support:** a Clock primitive (SystemClock/FixedClock) and a deterministic `stamp` effect ([#30](https://github.com/getmilpa/live/issues/30)) ([6ccc138](https://github.com/getmilpa/live/commit/6ccc138e904532c7d0c682c2985042b67d3cfb0a))

## [0.14.0](https://github.com/getmilpa/live/compare/v0.13.0...v0.14.0) (2026-08-27)


### Features

* **components:** a state can declare onExit effects — the full lifecycle in order ([#28](https://github.com/getmilpa/live/issues/28)) ([79243fc](https://github.com/getmilpa/live/commit/79243fcf388f5832b590907dc8a10678663e137a))

## [0.13.0](https://github.com/getmilpa/live/compare/v0.12.0...v0.13.0) (2026-08-27)


### Features

* **components:** a state can declare onEnter effects (v1 state-enter entry actions) ([#26](https://github.com/getmilpa/live/issues/26)) ([3eda9fc](https://github.com/getmilpa/live/commit/3eda9fc9a272598c6db80c49fa4c68c80009c94d))

## [0.12.0](https://github.com/getmilpa/live/compare/v0.11.0...v0.12.0) (2026-08-27)


### Features

* **components:** guard leaves can read v1 Refs (dot-path) and compare field-to-field via valueRef ([#24](https://github.com/getmilpa/live/issues/24)) ([aef2517](https://github.com/getmilpa/live/commit/aef25172b99ecedeb017c7de635c466ecbf643e8))

## [0.11.0](https://github.com/getmilpa/live/compare/v0.10.0...v0.11.0) (2026-08-27)


### Features

* **components:** compound transition guards (all/any/not), still data not code ([#22](https://github.com/getmilpa/live/issues/22)) ([c658da3](https://github.com/getmilpa/live/commit/c658da327436084f5ad1ca2cafa72c8726f656e0))

## [0.10.0](https://github.com/getmilpa/live/compare/v0.9.0...v0.10.0) (2026-08-27)


### Features

* **components:** a StateMachine transition can carry a declared guard (v1 Condition) ([#20](https://github.com/getmilpa/live/issues/20)) ([68c3133](https://github.com/getmilpa/live/commit/68c3133902114954e09dc386cc70973d9832151b))

## [0.9.0](https://github.com/getmilpa/live/compare/v0.8.0...v0.9.0) (2026-08-27)


### Features

* **components:** StateMachine's `fire` action is scoped per-event (scopeBy: event) ([#18](https://github.com/getmilpa/live/issues/18)) ([c534573](https://github.com/getmilpa/live/commit/c534573b1d60b1b3981fb1eb1b02f4938c709053))

## [0.8.0](https://github.com/getmilpa/live/compare/v0.7.0...v0.8.0) (2026-08-27)


### Features

* **components:** a StateMachine can be defined by props, not just baked into the class ([#16](https://github.com/getmilpa/live/issues/16)) ([ee8eee5](https://github.com/getmilpa/live/commit/ee8eee5001f366a813ebbd89533b9d6fbe11a85d))

## [0.7.0](https://github.com/getmilpa/live/compare/v0.6.0...v0.7.0) (2026-08-27)


### Features

* **components:** StateMachine transitions fire allow-listed effects (data, not code) ([#14](https://github.com/getmilpa/live/issues/14)) ([abf3640](https://github.com/getmilpa/live/commit/abf36403111285a4eec0f204ac128f4bbd686860))

## [0.6.0](https://github.com/getmilpa/live/compare/v0.5.1...v0.6.0) (2026-08-27)


### Features

* **components:** a closed declarative StateMachine component over the live wire ([#12](https://github.com/getmilpa/live/issues/12)) ([50b79db](https://github.com/getmilpa/live/commit/50b79db522931232bddbac5d29a7c65beacc775d))

## [0.4.1](https://github.com/getmilpa/live/compare/v0.4.0...v0.4.1) (2026-08-01)


### Bug Fixes

* **deps:** el pin de milpa/core acepta la linea 0.7 ([ffab11c](https://github.com/getmilpa/live/commit/ffab11cc5e0870262860e76c13b3db64c882d8b4))

## [0.4.0](https://github.com/getmilpa/live/compare/v0.3.0...v0.4.0) (2026-07-28)


### Features

* the falsifier for a candidate law, written before its verdict ([f826ca9](https://github.com/getmilpa/live/commit/f826ca99189071c38d4404503f616f8fb5668d5d))

## [0.3.0](https://github.com/getmilpa/live/compare/v0.2.0...v0.3.0) (2026-07-28)


### Features

* ship the conformance every surface renderer must answer ([d92b4b8](https://github.com/getmilpa/live/commit/d92b4b8707186dc91cde2130f9f374a93622d1c3))

## [0.2.0](https://github.com/getmilpa/live/compare/v0.1.1...v0.2.0) (2026-07-28)


### Features

* publicar Milpa\Live\Schema — de esquema JSON a formulario tipado ([ae400d3](https://github.com/getmilpa/live/commit/ae400d32cd479abcd7c031cb5c1db51a683129fc))

## [0.1.1](https://github.com/getmilpa/live/compare/v0.1.0...v0.1.1) (2026-07-12)


### Bug Fixes

* receive milpa/core 0.6 — pin bump ([1ffc933](https://github.com/getmilpa/live/commit/1ffc93394e7d8f73d7a66e840f04c72f87c6285f))

## 0.1.0 (2026-07-08)


### Features

* milpa/live initial public release ([96e4c6e](https://github.com/getmilpa/live/commit/96e4c6e8b8d15555331941ba8520b9ce0132339f))


### Miscellaneous Chores

* release 0.1.0 ([0c3fbbd](https://github.com/getmilpa/live/commit/0c3fbbdf6c0d1132f5aa978a3c2963121b46bc11))
