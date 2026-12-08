# YayExtra

WooCommerce extra product options plugin. Local development uses PHP (Composer + php-scoper) and a Vite React app in `apps/`.

## Prerequisites

- PHP and [Composer](https://getcomposer.org/)
- Node.js and [pnpm](https://pnpm.io/)
- GitHub access to `YayCommerce/yaycommerce-plugin-admin-shell`
- A running WordPress + WooCommerce site with this plugin in `wp-content/plugins/`

## Commands

From the plugin root:

```bash
bash run.sh dev:init   # first time: Composer, vendor-prefixed/, pnpm install
bash run.sh dev        # Vite admin app at http://localhost:3000
bash run.sh build      # production JS into assets/dist/
bash run.sh zip        # release zip in release/
```

`dev:init` is enough once per machine, as long as `vendor/` is still there. Keep `YAYE_IS_DEVELOPMENT` defined in `yayextra.php` so WordPress loads the Vite URL while `bash run.sh dev` is running.

`zip` needs `vendor/` from a previous `dev:init` on this machine. It prompts for plugin version, WordPress tested-up-to, and WooCommerce tested-up-to (Enter keeps the current values) and writes them to `yayextra.php` before packing.
