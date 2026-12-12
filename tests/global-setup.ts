import { execFileSync } from 'node:child_process';

/** Remove rows left behind by earlier failed runs, then seed demo staff. */
export default function globalSetup() {
    execFileSync('php', ['tests/cleanup.php'], {
        cwd: process.cwd(),
        stdio: 'inherit',
    });
    execFileSync('php', ['scripts/seed-demo.php'], {
        cwd: process.cwd(),
        stdio: 'inherit',
    });
}
