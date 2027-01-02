# Changelog

## [4.0.0-rc.5](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-rc.4...v4.0.0-rc.5) (2027-01-02)


### Bug Fixes

* do not lose a new client secret ([7fa41b5](https://github.com/Vatsim-Scandinavia/handover/commit/7fa41b5f49571b0a5daf85c19e1f9ca9d99654d6))
* label grant types that Handover does not support ([1439fa6](https://github.com/Vatsim-Scandinavia/handover/commit/1439fa6c4f18484fbc212748ef7fe0d0b11765fe))
* make OAuth client validation messages readable ([732248d](https://github.com/Vatsim-Scandinavia/handover/commit/732248d01386dc6fd52d4b459cfce2b05cc20b8d))
* say what redirect URIs are for and that they must match ([8a764ed](https://github.com/Vatsim-Scandinavia/handover/commit/8a764edae2b9baf7f80600e6ad2c82509d1aa482))


### Miscellaneous Chores

* update composer dependencies ([77e3391](https://github.com/Vatsim-Scandinavia/handover/commit/77e33914d0cc168de5c483ce856ead5e4d630fed))
* update npm dependencies ([d7f5f6a](https://github.com/Vatsim-Scandinavia/handover/commit/d7f5f6af74cea38847878febb91ae382a895ef7f))
* update rector to 2.9.8 ([6b96b6a](https://github.com/Vatsim-Scandinavia/handover/commit/6b96b6ab945a12611dea9eed346c76acca488df4))

## [4.0.0-rc.4](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-rc.3...v4.0.0-rc.4) (2026-12-31)


### Bug Fixes

* check the login state strictly and escape login errors ([e931069](https://github.com/Vatsim-Scandinavia/handover/commit/e931069995b16a36affcb65be73d84749d75a1ca))
* explain each grant type in the OAuth client form ([5dda664](https://github.com/Vatsim-Scandinavia/handover/commit/5dda664775df6a22aca6c2eeb504853bef7aa435))
* give the members page a stable order ([28436a9](https://github.com/Vatsim-Scandinavia/handover/commit/28436a99ba4281abb62c639734d1612c4f663fdf))
* keep secrets and member data out of Sentry and logs ([68282d1](https://github.com/Vatsim-Scandinavia/handover/commit/68282d1647d677ef9feab3c9649f9af71c860cd3))
* let groups:add-admin promote system-administrators again ([f2af995](https://github.com/Vatsim-Scandinavia/handover/commit/f2af995ea572bcf439b4a8b5a6814fe0f18d104e))
* mark required fields in the OAuth client form ([821f7c0](https://github.com/Vatsim-Scandinavia/handover/commit/821f7c0503f229ef960c9e7647e5626a382683c4))
* match manager rules on the exact tag and attribute value ([4965e42](https://github.com/Vatsim-Scandinavia/handover/commit/4965e42b25b89df0b86e7a6a50cf6643476244fe))
* refuse suspended and banned members everywhere ([530cd61](https://github.com/Vatsim-Scandinavia/handover/commit/530cd617861192a00f305a9d72ea7663ff0269d7))
* say members of any required group may sign in ([03a35db](https://github.com/Vatsim-Scandinavia/handover/commit/03a35db19141c952c66cfcf9325bacf7b33ac2cc))
* say when allowed origins are filled from redirect URIs ([e9d1ddc](https://github.com/Vatsim-Scandinavia/handover/commit/e9d1ddc53e56703bb353d11db91a3269d2cafb2a))
* show Recommended once on the OpenID Connect scopes heading ([0a34d1b](https://github.com/Vatsim-Scandinavia/handover/commit/0a34d1b0215e791655deca6f7f65ddaf1c7f38e5))
* warn that the client type is fixed for both types ([82ecb28](https://github.com/Vatsim-Scandinavia/handover/commit/82ecb280f73d10c23783e2968197e56e87bf8b3a))
* warn what deleting an OAuth client does to members ([9698a7d](https://github.com/Vatsim-Scandinavia/handover/commit/9698a7dbef1caac697728e1e7daf5a99845c1ba1))


### Miscellaneous Chores

* update composer dependencies ([a762806](https://github.com/Vatsim-Scandinavia/handover/commit/a762806388fea4eed632913accf571109f62647d))

## [4.0.0-rc.3](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-rc.2...v4.0.0-rc.3) (2026-12-31)


### Bug Fixes

* turn off the unused device code grant ([d63dab6](https://github.com/Vatsim-Scandinavia/handover/commit/d63dab61765e7a6e198be4eecf0f8360c55eff48))


### Miscellaneous Chores

* log VATSIM Connect responses that are not JSON ([500292b](https://github.com/Vatsim-Scandinavia/handover/commit/500292b73a562df3b67e5cad6441783c5600a7e3))

## [4.0.0-rc.2](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-rc.1...v4.0.0-rc.2) (2026-12-23)

You thought this release candidate would be a *proper* release candidate? Me too. Alas, here we are.

### ⚠ BREAKING CHANGES

* vatsim.pilotrating.id in /api/user and /api/v1/user is a number, such as 0, not "0". A service that compares it with a string or parses it with strict types must accept a number.
* a new client's request with no scopes fails with invalid_scope. A service that uses a new client must request its scopes by name. Clients that exist before the upgrade keep the default scopes.
* Handover no longer runs on PHP 8.3. Installations outside the Docker image need PHP 8.4 or 8.5.

### Features

* add group details to the UserInfo endpoint ([d365eee](https://github.com/Vatsim-Scandinavia/handover/commit/d365eee307d7821742e80b1607e3580c83b0cec1))
* add vatsim and country claims to OpenID Connect ([90385af](https://github.com/Vatsim-Scandinavia/handover/commit/90385afce03de848e8b54e8d893df76ed2d3bf3a))
* require new clients to name their scopes ([3323201](https://github.com/Vatsim-Scandinavia/handover/commit/33232016e9b2462488818b29f98795e41fcc6838))
* return user API names for the profile scope ([0458dbe](https://github.com/Vatsim-Scandinavia/handover/commit/0458dbea5a57f4394cb66d342557d3c736796ba0))


### Bug Fixes

* explain scope rules in the client form ([d26a154](https://github.com/Vatsim-Scandinavia/handover/commit/d26a15455fd53c18cb7edf696e3d8654936637e5))
* return country and division names, not N/A ([96b0dc6](https://github.com/Vatsim-Scandinavia/handover/commit/96b0dc68f552db1f778543c3c92e933f2354d4b3))
* return the pilot rating id as a number ([385b1f9](https://github.com/Vatsim-Scandinavia/handover/commit/385b1f9a9811b0208619f2ebcfd6a51c34473084))
* sort scopes by type in the client form ([e61ff0b](https://github.com/Vatsim-Scandinavia/handover/commit/e61ff0bbe9798ad2b29d1874a46e21b825155c82))
* unlink members on VATSIM's non-standard refresh rejection ([e703b14](https://github.com/Vatsim-Scandinavia/handover/commit/e703b145922e065addd9be4fc68c58ed8428a370))


### Miscellaneous Chores

* **deps:** update dependency @vitejs/plugin-vue to v6.1.2 ([#290](https://github.com/Vatsim-Scandinavia/handover/issues/290)) ([4d8b14f](https://github.com/Vatsim-Scandinavia/handover/commit/4d8b14fb8f88e1b5849732eed745227cfcc4e0d9))
* **deps:** update dependency laravel/ui to v4.6.4 ([#286](https://github.com/Vatsim-Scandinavia/handover/issues/286)) ([d8802bc](https://github.com/Vatsim-Scandinavia/handover/commit/d8802bce42180b90a8bdfa95c1d6a353f019585a))
* **deps:** update node.js to v26.15.1 ([#288](https://github.com/Vatsim-Scandinavia/handover/issues/288)) ([59e7ec3](https://github.com/Vatsim-Scandinavia/handover/commit/59e7ec3590d95fdb367149eac4837000c2aeaa3f))
* update composer dependencies ([04e4df5](https://github.com/Vatsim-Scandinavia/handover/commit/04e4df5b258e202adeee7b900182f86361407184))


### Build System

* require PHP 8.4 ([25c9e5f](https://github.com/Vatsim-Scandinavia/handover/commit/25c9e5f8facaf70985e2962a88e28ea1c2adedef))

## [4.0.0-rc.1](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.8...v4.0.0-rc.1) (2026-12-21)


### Features

* global last-admin rule on member removal ([6e15975](https://github.com/Vatsim-Scandinavia/handover/commit/6e1597519d366349e13200863d58426f9059a1e0))


### Bug Fixes

* demotion requires another admin group with members ([0e5b03a](https://github.com/Vatsim-Scandinavia/handover/commit/0e5b03a969af44aa35e208bcab4aab3c3b0f1a8a))
* **deps:** update dependency sass to v1.109.0 ([#284](https://github.com/Vatsim-Scandinavia/handover/issues/284)) ([4d8ecf7](https://github.com/Vatsim-Scandinavia/handover/commit/4d8ecf73d9f035962f4c5f2db56ab4b17c784469))
* only admins remove members of an admin group ([9f075d2](https://github.com/Vatsim-Scandinavia/handover/commit/9f075d21ac89e0905f90f425d9fd7a0c3a95e823))


### Performance Improvements

* drop the manageable groups cache ([6d3c6c1](https://github.com/Vatsim-Scandinavia/handover/commit/6d3c6c17d0df4c38bcc2015f43c01febb19e2898))


### Miscellaneous Chores

* **deps:** update dependency @vitejs/plugin-vue to v6.1.1 ([#270](https://github.com/Vatsim-Scandinavia/handover/issues/270)) ([e97cbe5](https://github.com/Vatsim-Scandinavia/handover/commit/e97cbe5e59f78056154b0229c91c2b732cb6a6e2))
* **deps:** update dependency alpinejs to v3.17.6 ([#269](https://github.com/Vatsim-Scandinavia/handover/issues/269)) ([c5113eb](https://github.com/Vatsim-Scandinavia/handover/commit/c5113eb3a188f25b9eba7114621899454cae577d))
* **deps:** update dependency axios to v1.22.0 ([#274](https://github.com/Vatsim-Scandinavia/handover/issues/274)) ([0b15fb9](https://github.com/Vatsim-Scandinavia/handover/commit/0b15fb9047bcef56f2424ca990f224a51a15d22a))
* **deps:** update dependency laravel/boost to v2.11.1 ([#271](https://github.com/Vatsim-Scandinavia/handover/issues/271)) ([ad665ca](https://github.com/Vatsim-Scandinavia/handover/commit/ad665cae6d44f7095e244caa2a4ab016522ca609))
* **deps:** update dependency laravel/framework to v13.44.1 ([#262](https://github.com/Vatsim-Scandinavia/handover/issues/262)) ([9367ca7](https://github.com/Vatsim-Scandinavia/handover/commit/9367ca7ac899ff7218ad1a17512afe741df4159e))
* **deps:** update dependency laravel/framework to v13.45.0 ([#272](https://github.com/Vatsim-Scandinavia/handover/issues/272)) ([5c7343a](https://github.com/Vatsim-Scandinavia/handover/commit/5c7343aeb0c73660f36897156834e56c0de8b0d2))
* **deps:** update dependency laravel/pint to v1.33.0 ([#287](https://github.com/Vatsim-Scandinavia/handover/issues/287)) ([a717c8e](https://github.com/Vatsim-Scandinavia/handover/commit/a717c8e6654046eca3753f23ae8d61d5e6a5f62f))
* **deps:** update dependency pdm to v2.29.8 ([#266](https://github.com/Vatsim-Scandinavia/handover/issues/266)) ([09bf984](https://github.com/Vatsim-Scandinavia/handover/commit/09bf9848668a060953b36a401206d1859951b385))
* **deps:** update dependency phpunit/phpunit to v12.5.47 ([#275](https://github.com/Vatsim-Scandinavia/handover/issues/275)) ([40b49d4](https://github.com/Vatsim-Scandinavia/handover/commit/40b49d47c46f4eae730b84399c26d7cdb09075b7))
* **deps:** update dependency rector/rector to v2.9.3 ([#277](https://github.com/Vatsim-Scandinavia/handover/issues/277)) ([bc370c5](https://github.com/Vatsim-Scandinavia/handover/commit/bc370c5fb546e16a9e5b67040cd5296cc6ad9773))
* **deps:** update dependency vite to v8.4.0 ([#264](https://github.com/Vatsim-Scandinavia/handover/issues/264)) ([cc68d43](https://github.com/Vatsim-Scandinavia/handover/commit/cc68d437395c53673769f552406956b029a95775))
* **deps:** update dependency vite to v8.4.1 ([#273](https://github.com/Vatsim-Scandinavia/handover/issues/273)) ([b03de7e](https://github.com/Vatsim-Scandinavia/handover/commit/b03de7ef834ffea4cf78b1a376ee940c23683488))
* **deps:** update dependency vite to v8.4.4 ([#281](https://github.com/Vatsim-Scandinavia/handover/issues/281)) ([8c52d1e](https://github.com/Vatsim-Scandinavia/handover/commit/8c52d1e8399918554ba0cc752a10b8a1b7d026c6))
* **deps:** update dependency vue to v3.5.47 ([#276](https://github.com/Vatsim-Scandinavia/handover/issues/276)) ([d114967](https://github.com/Vatsim-Scandinavia/handover/commit/d11496745537291f23224e3d662c86b88e10b066))
* **deps:** update mlocati/php-extension-installer docker tag to v2.13.4 ([#252](https://github.com/Vatsim-Scandinavia/handover/issues/252)) ([34151e4](https://github.com/Vatsim-Scandinavia/handover/commit/34151e4947827ef43047cbe82b0e73574a902d3c))
* **deps:** update node.js to v26.14.0 ([#268](https://github.com/Vatsim-Scandinavia/handover/issues/268)) ([c6a69af](https://github.com/Vatsim-Scandinavia/handover/commit/c6a69af08ce4b1463f5b8e51ef1ee512858ef91b))
* **release:** switch to rc channel ([#267](https://github.com/Vatsim-Scandinavia/handover/issues/267)) ([8f6eee3](https://github.com/Vatsim-Scandinavia/handover/commit/8f6eee3d5f91d1bbe0502830942ccacba06382a2))

## [4.0.0-beta.8](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.7...v4.0.0-beta.8) (2026-11-25)


### Features

* add group members by name as well as CID ([#257](https://github.com/Vatsim-Scandinavia/handover/issues/257)) ([41503c4](https://github.com/Vatsim-Scandinavia/handover/commit/41503c46daa67494ab1cae9977378c1d9999930c))
* pick groups to nest the same way as members ([#258](https://github.com/Vatsim-Scandinavia/handover/issues/258)) ([a8628ce](https://github.com/Vatsim-Scandinavia/handover/commit/a8628cefb42ee206f55b930f852d7fb6c731a225))
* show member of on the group page, with indirect groups ([#260](https://github.com/Vatsim-Scandinavia/handover/issues/260)) ([316e0ac](https://github.com/Vatsim-Scandinavia/handover/commit/316e0ac359c797c6e0fb07b2ea198c4ac2915197))


### Bug Fixes

* call nested groups member groups and member of ([#253](https://github.com/Vatsim-Scandinavia/handover/issues/253)) ([1d82ca5](https://github.com/Vatsim-Scandinavia/handover/commit/1d82ca5ff9c2e4d4b67cec50e60a87d8d800116a))
* count members of member groups in group member counts ([#254](https://github.com/Vatsim-Scandinavia/handover/issues/254)) ([f8a48aa](https://github.com/Vatsim-Scandinavia/handover/commit/f8a48aa0ed41d9a1e569b4d365197e2d5bd7d97f))
* give the members page sections more vertical room ([#256](https://github.com/Vatsim-Scandinavia/handover/issues/256)) ([8dc0bbc](https://github.com/Vatsim-Scandinavia/handover/commit/8dc0bbce8c5d06bd333f75a587bbc456aaf0084c))
* keep VATSIM tokens when a refresh fails in transit ([#249](https://github.com/Vatsim-Scandinavia/handover/issues/249)) ([2abb583](https://github.com/Vatsim-Scandinavia/handover/commit/2abb58364c6297ae6c6d845626a4787fac7e4ab1))
* keep wide tables from widening the page on phones ([#259](https://github.com/Vatsim-Scandinavia/handover/issues/259)) ([06cb708](https://github.com/Vatsim-Scandinavia/handover/commit/06cb70828750213a67afd2af243d729873d319fa))
* manage member groups on one members page ([#255](https://github.com/Vatsim-Scandinavia/handover/issues/255)) ([d4040bd](https://github.com/Vatsim-Scandinavia/handover/commit/d4040bdf83e40a290b403101608fccd93d0102d4))
* remove the broken VATSIM token accessor ([#244](https://github.com/Vatsim-Scandinavia/handover/issues/244)) ([c7aa3dc](https://github.com/Vatsim-Scandinavia/handover/commit/c7aa3dce986fff1a8100b6fb1df6c8135ced007d))


### Miscellaneous Chores

* **deps:** update mlocati/php-extension-installer docker tag to v2.13.3 ([#239](https://github.com/Vatsim-Scandinavia/handover/issues/239)) ([3919f9b](https://github.com/Vatsim-Scandinavia/handover/commit/3919f9bdcced9420ec1644129158e53bc5d5f5b0))

## [4.0.0-beta.7](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.6...v4.0.0-beta.7) (2026-11-23)


### ⚠ BREAKING CHANGES

* the legacy oauth_clients columns and the oauth_personal_access_clients table are gone. External tools must read redirect_uris and grant_types instead.

### Features

* copy a group's ID for connected apps ([#242](https://github.com/Vatsim-Scandinavia/handover/issues/242)) ([8f5c864](https://github.com/Vatsim-Scandinavia/handover/commit/8f5c864800d22e217021d52e0587efbc90cea001))
* drop legacy OAuth client columns ([77c6a36](https://github.com/Vatsim-Scandinavia/handover/commit/77c6a368136b80b219c2fb3e0a1f69fe8814cdac))


### Bug Fixes

* revoke refresh tokens in passport:client:delete ([7ae4b0a](https://github.com/Vatsim-Scandinavia/handover/commit/7ae4b0ac0529f39313e5af7a4aaa946c1ae121b4))

## [4.0.0-beta.6](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.5...v4.0.0-beta.6) (2026-11-23)

This update features a new, slightly cleaner, less centered, look for Handover which improves on error pages, next steps, group overview, apps, and customiztion options.

### Features

* add client policies for scopes, required groups and sessions ([c834088](https://github.com/Vatsim-Scandinavia/handover/commit/c834088aa1d5dd94096ab6c162ec52d03bcb6182))
* add OpenID Connect core ([69e0c0b](https://github.com/Vatsim-Scandinavia/handover/commit/69e0c0b32c6fcadf95753575a3abacc8893dd15d))
* add public clients, PKCE and CORS ([14d3312](https://github.com/Vatsim-Scandinavia/handover/commit/14d33121a505f522794fdb24e4337a0bf9a075f4))
* add RP-initiated logout ([894e04c](https://github.com/Vatsim-Scandinavia/handover/commit/894e04c15004db2e24bcd2280239f14c5ffd9d0a))
* add signing key rotation with kid and JWKS ([f82ee35](https://github.com/Vatsim-Scandinavia/handover/commit/f82ee35986bad84c5f362bb6138e7f70c5ce406f))
* **dashboard:** show services and groups as strips ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **dpp:** lay out the privacy summary as a list ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **errors:** add APP_OWNER_SUPPORT for the support line ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **errors:** brand the error pages ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **errors:** explain each error and the next step ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **landing:** explain what Handover is for ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **oauth:** add next steps to the refused page ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **theme:** add light and dark themes with a local toggle ([#231](https://github.com/Vatsim-Scandinavia/handover/issues/231)) ([c10a1a6](https://github.com/Vatsim-Scandinavia/handover/commit/c10a1a66a66ca8ad26d30c810afcedb2771b1605))
* **theme:** rework for usability, readability & simplicity ([#233](https://github.com/Vatsim-Scandinavia/handover/issues/233)) ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **ui:** move member pages to a left-aligned sheet and top bar ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **ui:** share one top bar between member and management pages ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))


### Bug Fixes

* **copy:** use "log in" and "log out" as verbs ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **dashboard:** link linked services to their origin ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **dashboard:** render linked services on the server ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **dashboard:** replace the data protection banner with a plain note ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **dashboard:** wrap group rows on narrow screens ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **dpp:** raise the privacy summary's text contrast ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* let confidential clients send Origin, allow loopback IPs ([1931bd4](https://github.com/Vatsim-Scandinavia/handover/commit/1931bd43b2572f8e90647f8e4a3d5423049417c9))
* **theme:** darken the page background in dark mode ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **theme:** tint dark cards and lighten outline buttons ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **ui:** give each member page its own title ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **ui:** keep footer links readable on hover ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **ui:** keep the management links readable on hover ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))
* **ui:** make the management links read as links ([52287b3](https://github.com/Vatsim-Scandinavia/handover/commit/52287b380d6b032ac54436ca01de8b2ce398663e))


### Miscellaneous Chores

* **deps:** update dependency vue to v3.5.46 ([#226](https://github.com/Vatsim-Scandinavia/handover/issues/226)) ([357a4c4](https://github.com/Vatsim-Scandinavia/handover/commit/357a4c4c059ec5aedbf44d0e1b068fbf0307cac9))

## [4.0.0-beta.5](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.4...v4.0.0-beta.5) (2026-11-19)


### Miscellaneous Chores

* **deps:** update dependency phpunit/phpunit to v12.5.45 ([#218](https://github.com/Vatsim-Scandinavia/handover/issues/218)) ([13e3cfc](https://github.com/Vatsim-Scandinavia/handover/commit/13e3cfce3430d98b57ecb29cb9d01b7ca3207d34))
* **deps:** update dependency sentry/sentry-laravel to v4.31.0 ([#219](https://github.com/Vatsim-Scandinavia/handover/issues/219)) ([14031be](https://github.com/Vatsim-Scandinavia/handover/commit/14031be1d266f07f4562a7963c246fae6a513759))


### Continuous Integration

* build images on tag pushes again ([ad6148b](https://github.com/Vatsim-Scandinavia/handover/commit/ad6148bc593c968bc90d7e8ebbbaa8be1c2a105f))

## [4.0.0-beta.4](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.3...v4.0.0-beta.4) (2026-11-19)


### Features

* search and group the groups overview ([#221](https://github.com/Vatsim-Scandinavia/handover/issues/221)) ([3c1e10c](https://github.com/Vatsim-Scandinavia/handover/commit/3c1e10c6cbadaba8d61bbfbe84fd8331a2f9c6f1))


### Bug Fixes

* **deps:** update dependency sass to v1.108.2 ([#199](https://github.com/Vatsim-Scandinavia/handover/issues/199)) ([368f578](https://github.com/Vatsim-Scandinavia/handover/commit/368f578257edea2df01efb8b5af1cb1225c5b62d))
* drop the global icon margin ([#220](https://github.com/Vatsim-Scandinavia/handover/issues/220)) ([bd41aab](https://github.com/Vatsim-Scandinavia/handover/commit/bd41aab5fab66fbf3d4dd8a1c57e0a595a7d6dc1))
* keep group page in edit mode after saving ([#222](https://github.com/Vatsim-Scandinavia/handover/issues/222)) ([6496e55](https://github.com/Vatsim-Scandinavia/handover/commit/6496e55341923f7df11ee978636705e70af8c91e))


### Miscellaneous Chores

* **deps:** update actions/cache action to v6 ([#200](https://github.com/Vatsim-Scandinavia/handover/issues/200)) ([ff52e15](https://github.com/Vatsim-Scandinavia/handover/commit/ff52e15dd75a589d43b997441d6b29e11974ba5b))
* **deps:** update actions/checkout action to v7 ([#201](https://github.com/Vatsim-Scandinavia/handover/issues/201)) ([6797537](https://github.com/Vatsim-Scandinavia/handover/commit/6797537e51359c2394cd0fb6a75d88dbdf0a1677))
* **deps:** update actions/setup-node action to v7 ([#202](https://github.com/Vatsim-Scandinavia/handover/issues/202)) ([3c3a449](https://github.com/Vatsim-Scandinavia/handover/commit/3c3a4493cad66db9da6d38979491f96f4df5f15a))
* **deps:** update dependency @vitejs/plugin-vue to v6.0.11 ([#176](https://github.com/Vatsim-Scandinavia/handover/issues/176)) ([07ade3b](https://github.com/Vatsim-Scandinavia/handover/commit/07ade3b098fc27b6374554fd68687cee11d05bf0))
* **deps:** update dependency alpinejs to v3.17.5 ([#186](https://github.com/Vatsim-Scandinavia/handover/issues/186)) ([29e2ea2](https://github.com/Vatsim-Scandinavia/handover/commit/29e2ea22e5ceef3df134e98f40a2e8da94751661))
* **deps:** update dependency axios to v1.21.1 ([#187](https://github.com/Vatsim-Scandinavia/handover/issues/187)) ([f812dcd](https://github.com/Vatsim-Scandinavia/handover/commit/f812dcd1509d438e5fbf78188deb3c330dc13df8))
* **deps:** update dependency barryvdh/laravel-debugbar to v4.4.5 ([#177](https://github.com/Vatsim-Scandinavia/handover/issues/177)) ([6580664](https://github.com/Vatsim-Scandinavia/handover/commit/6580664d8b3f465a44f664e52b1a52c6b8743191))
* **deps:** update dependency bootstrap to v5.3.9 ([#179](https://github.com/Vatsim-Scandinavia/handover/issues/179)) ([a474d28](https://github.com/Vatsim-Scandinavia/handover/commit/a474d2877d4401b21b4336d3137e77ec3347ba6c))
* **deps:** update dependency jquery to v4.1.0 ([#188](https://github.com/Vatsim-Scandinavia/handover/issues/188)) ([ea0dfb8](https://github.com/Vatsim-Scandinavia/handover/commit/ea0dfb80ce05ab75569f2d0e71b1a7d557539fe3))
* **deps:** update dependency laravel-vite-plugin to v3.2.1 ([#189](https://github.com/Vatsim-Scandinavia/handover/issues/189)) ([25689d2](https://github.com/Vatsim-Scandinavia/handover/commit/25689d221f06cca7f63cd870185e09051412f710))
* **deps:** update dependency laravel/boost to v2.10.4 ([#190](https://github.com/Vatsim-Scandinavia/handover/issues/190)) ([554acd3](https://github.com/Vatsim-Scandinavia/handover/commit/554acd3570967e87ae2b24bd27f4a3ecc4927d94))
* **deps:** update dependency laravel/framework to v13.43.0 ([#191](https://github.com/Vatsim-Scandinavia/handover/issues/191)) ([9381a7c](https://github.com/Vatsim-Scandinavia/handover/commit/9381a7c707d964c3b3542a3ca9dd9c6bb518c0de))
* **deps:** update dependency laravel/passport to v13.12.0 ([#192](https://github.com/Vatsim-Scandinavia/handover/issues/192)) ([e1eca31](https://github.com/Vatsim-Scandinavia/handover/commit/e1eca312d1dd026245953c80eadb752248e11262))
* **deps:** update dependency laravel/tinker to v3.2.0 ([#193](https://github.com/Vatsim-Scandinavia/handover/issues/193)) ([5f2f66b](https://github.com/Vatsim-Scandinavia/handover/commit/5f2f66bb918b65c60221f8dd0f81f8dbf03d510c))
* **deps:** update dependency league/oauth2-client to v2.9.1 ([#180](https://github.com/Vatsim-Scandinavia/handover/issues/180)) ([88f80aa](https://github.com/Vatsim-Scandinavia/handover/commit/88f80aa2926ddb9993d7022309b4b5734657b154))
* **deps:** update dependency mockery/mockery to v1.6.15 ([#181](https://github.com/Vatsim-Scandinavia/handover/issues/181)) ([1340f13](https://github.com/Vatsim-Scandinavia/handover/commit/1340f13c0b4ba190d29c55628569e21a32073f68))
* **deps:** update dependency node to v26 ([#203](https://github.com/Vatsim-Scandinavia/handover/issues/203)) ([3fdfcfb](https://github.com/Vatsim-Scandinavia/handover/commit/3fdfcfbde081e396e7e0559eae13a5fb14db3a8b))
* **deps:** update dependency nunomaduro/collision to v8.9.6 ([#182](https://github.com/Vatsim-Scandinavia/handover/issues/182)) ([267978d](https://github.com/Vatsim-Scandinavia/handover/commit/267978dd34f4bfed3c8123692f171e1948834766))
* **deps:** update dependency phpunit/phpunit to v12.5.44 ([#183](https://github.com/Vatsim-Scandinavia/handover/issues/183)) ([eee9e9a](https://github.com/Vatsim-Scandinavia/handover/commit/eee9e9acdd6619a742e45805178719828d597be6))
* **deps:** update dependency sentry/sentry-laravel to v4.30.0 ([#194](https://github.com/Vatsim-Scandinavia/handover/issues/194)) ([73ec061](https://github.com/Vatsim-Scandinavia/handover/commit/73ec061576d759a7cb60043ba894188e3da26477))
* **deps:** update dependency vite to v8.3.8 ([#195](https://github.com/Vatsim-Scandinavia/handover/issues/195)) ([128d194](https://github.com/Vatsim-Scandinavia/handover/commit/128d1948c2052a238b524f9cd7151fc141c0adff))
* **deps:** update dependency vue to v3.5.45 ([#184](https://github.com/Vatsim-Scandinavia/handover/issues/184)) ([ffe9cac](https://github.com/Vatsim-Scandinavia/handover/commit/ffe9cacc6f7523b3bd5cf6b84e1f05056ac9e6cd))
* **deps:** update docker.io/library/php docker tag to v8.5.12 ([#196](https://github.com/Vatsim-Scandinavia/handover/issues/196)) ([1521f99](https://github.com/Vatsim-Scandinavia/handover/commit/1521f99abb12c7f82c6ac357f317e54d8897bc0c))
* **deps:** update docker/build-push-action action to v7 ([#205](https://github.com/Vatsim-Scandinavia/handover/issues/205)) ([f162037](https://github.com/Vatsim-Scandinavia/handover/commit/f162037d14ab223e30db249dfbd9498a88ccd5e0))
* **deps:** update docker/login-action action to v4 ([#206](https://github.com/Vatsim-Scandinavia/handover/issues/206)) ([ecde8ce](https://github.com/Vatsim-Scandinavia/handover/commit/ecde8ce2f634c21af47244f5ddbb3bb9beb71f27))
* **deps:** update docker/metadata-action action to v6 ([#207](https://github.com/Vatsim-Scandinavia/handover/issues/207)) ([f80e9f8](https://github.com/Vatsim-Scandinavia/handover/commit/f80e9f8991f4c847b1987bcb10c879e7926ca8de))
* **deps:** update docker/setup-buildx-action action to v4 ([#208](https://github.com/Vatsim-Scandinavia/handover/issues/208)) ([918c2a4](https://github.com/Vatsim-Scandinavia/handover/commit/918c2a408b5e9cfd3f8ebcb16db05d7a662fcd31))
* **deps:** update github artifact actions ([284f254](https://github.com/Vatsim-Scandinavia/handover/commit/284f254bed8befcdcaf7312fae0679e50b644416))
* **deps:** update github artifact actions (major) ([#209](https://github.com/Vatsim-Scandinavia/handover/issues/209)) ([284f254](https://github.com/Vatsim-Scandinavia/handover/commit/284f254bed8befcdcaf7312fae0679e50b644416))
* **deps:** update googleapis/release-please-action action to v5 ([#210](https://github.com/Vatsim-Scandinavia/handover/issues/210)) ([5c4e2c1](https://github.com/Vatsim-Scandinavia/handover/commit/5c4e2c18af2055ce5759e2d4809874882b1c50df))
* **deps:** update mlocati/php-extension-installer docker tag to v2.13.2 ([#197](https://github.com/Vatsim-Scandinavia/handover/issues/197)) ([ff12e0b](https://github.com/Vatsim-Scandinavia/handover/commit/ff12e0ba07b6503e340a9cc87f187d35c526d027))
* **deps:** update mysql docker tag to v26 ([#211](https://github.com/Vatsim-Scandinavia/handover/issues/211)) ([299760e](https://github.com/Vatsim-Scandinavia/handover/commit/299760ecfb4f16e48dec22d23af9295689f4f596))
* **deps:** update mysql docker tag to v8.4.13 ([#185](https://github.com/Vatsim-Scandinavia/handover/issues/185)) ([ec173a7](https://github.com/Vatsim-Scandinavia/handover/commit/ec173a7b7c22a8b0ef99377a6954d6ac3d6759c5))
* **deps:** update node.js to v26 ([#212](https://github.com/Vatsim-Scandinavia/handover/issues/212)) ([97ac238](https://github.com/Vatsim-Scandinavia/handover/commit/97ac238e201f73d9b034246137eef3e05372c0c4))

## [4.0.0-beta.3](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.2...v4.0.0-beta.3) (2026-11-19)


### Bug Fixes

* **oauth:** redirect guests to login on /oauth/authorize ([#175](https://github.com/Vatsim-Scandinavia/handover/issues/175)) ([8f51758](https://github.com/Vatsim-Scandinavia/handover/commit/8f51758402abb30515fab5e438ac3e54f15608b1))


### Miscellaneous Chores

* Configure Renovate ([#169](https://github.com/Vatsim-Scandinavia/handover/issues/169)) ([fe9b672](https://github.com/Vatsim-Scandinavia/handover/commit/fe9b672f740f0222b56c50d0a3e8a4c6e4dabf25))
* **deps:** update dependency axios to v1.20.0 [security] ([#172](https://github.com/Vatsim-Scandinavia/handover/issues/172)) ([5cac0cf](https://github.com/Vatsim-Scandinavia/handover/commit/5cac0cf48d1079a73125009f798c2fa244788494))
* **deps:** update dependency laravel/framework to v13.40.0 [security] ([#173](https://github.com/Vatsim-Scandinavia/handover/issues/173)) ([b76774e](https://github.com/Vatsim-Scandinavia/handover/commit/b76774ee18ca5c4606e65af56c2cbf425560e9bd))
* **deps:** update dependency vite to v8.2.4 [security] ([#171](https://github.com/Vatsim-Scandinavia/handover/issues/171)) ([3a01f75](https://github.com/Vatsim-Scandinavia/handover/commit/3a01f754eaad832fa25d0918b344383d2bb4e064))

## [4.0.0-beta.2](https://github.com/Vatsim-Scandinavia/handover/compare/v4.0.0-beta.1...v4.0.0-beta.2) (2026-11-19)


### Bug Fixes

* **dashboard:** list authorized clients again on Passport 13 ([80e3a91](https://github.com/Vatsim-Scandinavia/handover/commit/80e3a91596fb1648434dc4563706565889ad97ef))


### Miscellaneous Chores

* drop release-please last-release-sha after 4.0.0-beta.1 ([9f4032f](https://github.com/Vatsim-Scandinavia/handover/commit/9f4032f14f3ad1bfbeb48ade9805410877f3de7a))

## [4.0.0-beta.1](https://github.com/Vatsim-Scandinavia/handover/compare/v3.3.1...v4.0.0-beta.1) (2026-11-19)


### ⚠ BREAKING CHANGES

* new clients get UUIDv7 ids instead of integers. A relying party that expects a numeric client id fails with a new client. Existing clients keep their ids.
* access tokens expire after 1 hour instead of 1 month. A client that uses an access token for longer must refresh it.
* **passport:** Without an authorization view bound, a Handover install running Passport 13 cannot complete any OAuth authorization; the provider is non-functional.
* **passport:** Passport v13 changes the returned fields, even with this enabled, from 'client.redirect' to 'client.redirect_uris'.

### Features

* add /api/v1/user alias and drop stale scope comment ([#165](https://github.com/Vatsim-Scandinavia/handover/issues/165)) ([0cbd943](https://github.com/Vatsim-Scandinavia/handover/commit/0cbd9432b7f6b0987ddd3493d5fe1da09ec1acff))
* adopt Passport 13 client schema with UUID ids ([#167](https://github.com/Vatsim-Scandinavia/handover/issues/167)) ([8486b22](https://github.com/Vatsim-Scandinavia/handover/commit/8486b223e7a04f1e70fe55fd64163827ac1292e9))
* **dashboard:** app-owned authorized-clients endpoint ([4c832a6](https://github.com/Vatsim-Scandinavia/handover/commit/4c832a6a19949491009718d04976450c24d6c39b))
* **groups:** add nested groups with transitive membership ([10f6094](https://github.com/Vatsim-Scandinavia/handover/commit/10f609454e4a66a20a00398ad38465196ed7028c))
* shorten token lifetimes and revoke old refresh tokens ([#166](https://github.com/Vatsim-Scandinavia/handover/issues/166)) ([32de985](https://github.com/Vatsim-Scandinavia/handover/commit/32de985ea12a49717f829896800c65b172dc8a0e))
* unified group admin page and OAuth clients admin view ([77d8088](https://github.com/Vatsim-Scandinavia/handover/commit/77d80883cc0a1775d03c173cfd13dc3bf8ffd16e))


### Bug Fixes

* **deps:** update frontend dependencies and drop unused packages ([6c735a8](https://github.com/Vatsim-Scandinavia/handover/commit/6c735a8531bc8ad8d62a98b4ff938643ffbd581f))
* **deps:** upgrade laravel/framework to v13 ([#159](https://github.com/Vatsim-Scandinavia/handover/issues/159)) ([ed7f242](https://github.com/Vatsim-Scandinavia/handover/commit/ed7f24281e83f623f3c28e4edec85f3ffa1c5462))
* **deps:** upgrade non-framework dependencies to latest major ([#158](https://github.com/Vatsim-Scandinavia/handover/issues/158)) ([fc04a48](https://github.com/Vatsim-Scandinavia/handover/commit/fc04a48f4fdefbb33595466b47dd8479f43046e0))
* **docker:** upgrade PHP to 8.3.36 for security fixes ([d787532](https://github.com/Vatsim-Scandinavia/handover/commit/d78753250df518efc3312f94a265c0edef13785e))
* **frontend:** bundle FontAwesome 7 webfonts via [@use](https://github.com/use) ([c5ae229](https://github.com/Vatsim-Scandinavia/handover/commit/c5ae22930983e864600e2bd9c25f8541943b32f1))
* **groups:** make grantingRulesFor() closures push by reference ([10f6094](https://github.com/Vatsim-Scandinavia/handover/commit/10f609454e4a66a20a00398ad38465196ed7028c))
* **passport:** bind authorization view for headless Passport 13 ([5b35302](https://github.com/Vatsim-Scandinavia/handover/commit/5b35302b77d692574e51a292ed6e522b1cda1182))
* **passport:** implement OAuthenticatable contract on User ([bd74707](https://github.com/Vatsim-Scandinavia/handover/commit/bd7470790ceabf92fac0e296b6a1ab4ec67572c7))
* **passport:** re-enable JSON API routes and use redirect_uris ([37849f3](https://github.com/Vatsim-Scandinavia/handover/commit/37849f35c03a9af64ac0efbc937b68e0ce81ee05))
* **passport:** retain integer client ids on legacy schema ([844c7a2](https://github.com/Vatsim-Scandinavia/handover/commit/844c7a2aca53271248e861bc2375f367cab90e04))


### Miscellaneous Chores

* **deps:** upgrade various backend dependencies ([#155](https://github.com/Vatsim-Scandinavia/handover/issues/155)) ([a4ff521](https://github.com/Vatsim-Scandinavia/handover/commit/a4ff52191e3026f5081de7761f9014c2f0008e37))
* **fix/php-8.3.36:** release 3.3.1 ([#162](https://github.com/Vatsim-Scandinavia/handover/issues/162)) ([3818540](https://github.com/Vatsim-Scandinavia/handover/commit/38185400f90e1a8da0e853f74300c25e922f782c))
* **frontend:** replace deprecated darken() with color.adjust() ([b2bde9a](https://github.com/Vatsim-Scandinavia/handover/commit/b2bde9abc723b8cfff1f1c28f8cb80e3269d7315))
* ignore .phpunit.cache directory ([9bee49e](https://github.com/Vatsim-Scandinavia/handover/commit/9bee49eb7b27cf2e05d50b05f52061c4cc40db16))
* release 4.0.0-beta.1 ([3f2d707](https://github.com/Vatsim-Scandinavia/handover/commit/3f2d70753b20331ed0dd50d7d4b971a69a854647))
* start release-please search after v3.3.0 ([ea72d27](https://github.com/Vatsim-Scandinavia/handover/commit/ea72d277778d68fe96d14258bd798ba1a4c001ad))
* update flake ([472811e](https://github.com/Vatsim-Scandinavia/handover/commit/472811e3897229439c5ef685ce1d707310a8281a))

## [3.3.1](https://github.com/Vatsim-Scandinavia/handover/compare/v3.3.0...v3.3.1) (2026-10-24)


### Bug Fixes

* **docker:** upgrade PHP to 8.3.36 for security fixes ([999a328](https://github.com/Vatsim-Scandinavia/handover/commit/999a328a1c03a8792245898c63821de68e72ae05))

## [3.3.0](https://github.com/Vatsim-Scandinavia/handover/compare/v3.2.0...v3.3.0) (2026-06-21)


### Features

* **groups:** add attribute, tag, and direct group management system ([#150](https://github.com/Vatsim-Scandinavia/handover/issues/150)) ([c8f49d4](https://github.com/Vatsim-Scandinavia/handover/commit/c8f49d47c79c25014c7a5835b851d38eacbf25e8))
* **groups:** add groups:add-admin artisan command  ([#150](https://github.com/Vatsim-Scandinavia/handover/issues/150)) ([c8f49d4](https://github.com/Vatsim-Scandinavia/handover/commit/c8f49d47c79c25014c7a5835b851d38eacbf25e8))
* **groups:** add web interface for handling groups ([#150](https://github.com/Vatsim-Scandinavia/handover/issues/150)) ([c8f49d4](https://github.com/Vatsim-Scandinavia/handover/commit/c8f49d47c79c25014c7a5835b851d38eacbf25e8))
* **oauth:** add groups OAuth scope and API response ([#150](https://github.com/Vatsim-Scandinavia/handover/issues/150)) ([c8f49d4](https://github.com/Vatsim-Scandinavia/handover/commit/c8f49d47c79c25014c7a5835b851d38eacbf25e8))


### Bug Fixes

* add a version link to the groups page ([#151](https://github.com/Vatsim-Scandinavia/handover/issues/151)) ([654d2a6](https://github.com/Vatsim-Scandinavia/handover/commit/654d2a6774f15a0924ca4a8386b648da5be3bc63))
* **deps:** update all deps within current ranges ([#143](https://github.com/Vatsim-Scandinavia/handover/issues/143)) ([09780f5](https://github.com/Vatsim-Scandinavia/handover/commit/09780f54c05c95ca4e3a828d945d10fabc2037be))
* **groups:** prevent non-admins from adding members to admin groups ([#152](https://github.com/Vatsim-Scandinavia/handover/issues/152)) ([ec8f885](https://github.com/Vatsim-Scandinavia/handover/commit/ec8f88593d3705e4be39c9024719b0dbd7b32614))
* return headers at the right time by removing erronous newline ([#145](https://github.com/Vatsim-Scandinavia/handover/issues/145)) ([8bfff5d](https://github.com/Vatsim-Scandinavia/handover/commit/8bfff5defbc8459b73455fdf0ef65b2ae01fa7d7))
