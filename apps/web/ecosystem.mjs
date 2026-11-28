import { existsSync } from "node:fs";
import { dirname, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const appDir = dirname(fileURLToPath(import.meta.url));
const localNextBin = resolve(appDir, "node_modules/next/dist/bin/next");
const workspaceNextBin = resolve(appDir, "../../node_modules/next/dist/bin/next");
const nextScript = existsSync(localNextBin) ? localNextBin : workspaceNextBin;

const ecosystemConfig = {
  apps: [
    {
      name: "mcs-network-frontend",
      script: nextScript,
      args: "start -p 3000",
      cwd: appDir,
      instances: "max",
      exec_mode: "cluster",
      autorestart: true,
      watch: false,
      max_memory_restart: "1G",
      kill_timeout: 5000,
      wait_ready: true,
      listen_timeout: 8000,
      exp_backoff_restart_delay: 100,
      log_date_format: "YYYY-MM-DD HH:mm:ss Z",
      out_file: "./logs/pm2-out.log",
      error_file: "./logs/pm2-error.log",
      merge_logs: true,
      env: {
        NODE_ENV: "production",
        PORT: 3000,
      },
      env_production: {
        NODE_ENV: "production",
        PORT: 3000,
      },
    },
  ],
};

export default ecosystemConfig;
