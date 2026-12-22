#!/usr/bin/env node
/*
 * =====================================================================
 * NAVIX / ROUTEWISE  -  Account administration CLI
 * =====================================================================
 * Create, read, update and delete accounts (admins by default).
 * Passwords are hashed with bcrypt cost 10 (PHP password_verify-compatible)
 * and an AES-256-GCM copy is kept in users.password_enc so this CLI can show
 * the plain password when viewing an account.
 *
 *   cd scripts
 *   npm install
 *   node admin.js help
 *
 * DB_HOST / DB_PORT / DB_USER / DB_PASS / DB_NAME override the connection.
 * =====================================================================
 */

const crypto = require("crypto");
const fs = require("fs");
const path = require("path");
const readline = require("readline");
const mysql = require("mysql2/promise");
const bcrypt = require("bcryptjs");

const ROLES = ["admin", "dispatcher", "driver", "customer"];
const STATUSES = ["active", "suspended", "disabled"];
const BOOL_FLAGS = new Set(["help", "yes", "json", "upsert"]);
const SHORT_FLAGS = { h: "help", y: "yes", j: "json" };
const UPDATE_MAP = {
    name: "full_name",
    email: "email",
    phone: "phone",
    address: "address",
    role: "role",
    status: "account_status",
};

const DB = {
    host: process.env.DB_HOST || "127.0.0.1",
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER || "root",
    password: process.env.DB_PASS || "",
    database: process.env.DB_NAME || "routewise_db",
};

// ---------------------------------------------------------------------
// Password encryption (AES-256-GCM) - lets this CLI show plain passwords
// ---------------------------------------------------------------------
const CRYPTO_PREFIX = "v1:";
const CRYPTO_CIPHER = "aes-256-gcm";
const CRYPTO_IV_LENGTH = 12;
const CRYPTO_TAG_LENGTH = 16;

let cryptoKey = null;

function passwordKeyFile() {
    return path.join(__dirname, "..", "storage", "password.key");
}

function decodeKey(value) {
    value = String(value).trim();
    if (value.startsWith("base64:")) {
        const raw = Buffer.from(value.slice(7), "base64");
        return raw.length === 32 ? raw : null;
    }
    if (value.startsWith("hex:")) {
        const raw = Buffer.from(value.slice(4), "hex");
        return raw.length === 32 ? raw : null;
    }
    const fromBase64 = Buffer.from(value, "base64");
    if (fromBase64.length === 32) return fromBase64;
    if (/^[0-9a-f]{64}$/i.test(value)) {
        const raw = Buffer.from(value, "hex");
        return raw.length === 32 ? raw : null;
    }
    return Buffer.byteLength(value) === 32 ? Buffer.from(value) : null;
}

function loadPasswordKey() {
    if (cryptoKey) return cryptoKey;

    const fromEnv = process.env.NAVIX_PASSWORD_KEY;
    if (fromEnv) {
        const raw = decodeKey(fromEnv);
        if (!raw) throw new Error("NAVIX_PASSWORD_KEY must be 32 bytes (raw, base64 or hex).");
        cryptoKey = raw;
        return cryptoKey;
    }

    const file = passwordKeyFile();
    if (fs.existsSync(file)) {
        const raw = Buffer.from(fs.readFileSync(file, "utf8").trim(), "base64");
        if (raw.length !== 32) throw new Error(`Password key file is invalid: ${file}`);
        cryptoKey = raw;
        return cryptoKey;
    }

    fs.mkdirSync(path.dirname(file), { recursive: true, mode: 0o700 });
    const raw = crypto.randomBytes(32);
    fs.writeFileSync(file, raw.toString("base64"), { mode: 0o600 });
    cryptoKey = raw;
    console.log(`\n  +  created password key ${file}\n     keep it private; delete it and stored passwords can no longer be shown.\n`);
    return cryptoKey;
}

function encryptPassword(plain) {
    const iv = crypto.randomBytes(CRYPTO_IV_LENGTH);
    const cipher = crypto.createCipheriv(CRYPTO_CIPHER, loadPasswordKey(), iv, {
        authTagLength: CRYPTO_TAG_LENGTH,
    });
    const ciphertext = Buffer.concat([cipher.update(String(plain), "utf8"), cipher.final()]);
    const tag = cipher.getAuthTag();
    return CRYPTO_PREFIX + Buffer.concat([iv, tag, ciphertext]).toString("base64");
}

function decryptPassword(payload) {
    if (!payload) return null;
    let value = String(payload);
    if (value.startsWith(CRYPTO_PREFIX)) value = value.slice(CRYPTO_PREFIX.length);
    const raw = Buffer.from(value, "base64");
    if (raw.length <= CRYPTO_IV_LENGTH + CRYPTO_TAG_LENGTH) return null;
    const iv = raw.subarray(0, CRYPTO_IV_LENGTH);
    const tag = raw.subarray(CRYPTO_IV_LENGTH, CRYPTO_IV_LENGTH + CRYPTO_TAG_LENGTH);
    const ciphertext = raw.subarray(CRYPTO_IV_LENGTH + CRYPTO_TAG_LENGTH);
    try {
        const decipher = crypto.createDecipheriv(CRYPTO_CIPHER, loadPasswordKey(), iv, {
            authTagLength: CRYPTO_TAG_LENGTH,
        });
        decipher.setAuthTag(tag);
        return Buffer.concat([decipher.update(ciphertext), decipher.final()]).toString("utf8");
    } catch {
        return null;
    }
}

// Passwords used by the demo seed data. When an older account has no
// encrypted copy, try these against its bcrypt hash once and store the
// matching plaintext so it can be shown from now on.
const KNOWN_PASSWORDS = ["password123", "Admin@123"];

async function revealPassword(db, user) {
    if (user.password_enc) return decryptPassword(user.password_enc);

    for (const candidate of KNOWN_PASSWORDS) {
        if (bcrypt.compareSync(candidate, user.password_hash)) {
            const encrypted = encryptPassword(candidate);
            await db.query("UPDATE users SET password_enc = ? WHERE id = ?", [encrypted, user.id]);
            user.password_enc = encrypted;
            return candidate;
        }
    }

    return null;
}

// ---------------------------------------------------------------------
// Argument parsing / help
// ---------------------------------------------------------------------
function usage(topic) {
    const general = `
Navix / RouteWise account CLI

Usage:
  node admin.js                  interactive menu (asks you for each value)
  node admin.js <command> [target] [options]

Commands:
  create                 Create an account (defaults to an admin)
  list                   List accounts (filter with --role / --status / --search)
  get <id|email>         Show one account and its driver profile, if any
  update <id|email>      Change fields on an account
  delete <id|email>      Delete an account (requires --yes)
  help [command]         Show this text or help for one command

Targets may be a numeric user id or an exact email address.

Options:
  --name TEXT            Full name
  --email TEXT           Login email (unique)
  --phone TEXT           Phone number (empty string clears it)
  --address TEXT         Address (empty string clears it)
  --password TEXT        New password (min 8 chars; generated if omitted)
  --role ROLE            admin | dispatcher | driver | customer
  --status STATUS        active | suspended | disabled
  --search TEXT          Filter list by name, email or phone
  --limit N              Max rows for list (default 50, max 200)
  --upsert               create: update the account if the email already exists
  --json                 Machine-readable JSON output
  -y, --yes              Confirm a delete
  -h, --help             Show help

Env defaults for create:
  ADMIN_NAME / ADMIN_EMAIL / ADMIN_PHONE / ADMIN_PASS

Examples:
  node admin.js create --name "Site Admin" --email admin@navix.local --password 'Admin@123'
  node admin.js list --role admin --status active
  node admin.js get 1
  node admin.js update admin@navix.local --phone 03001234567 --status suspended
  node admin.js delete 7 --yes
`;
    const details = {
        create: `
node admin.js create [options]

Creates an account. Omitted values fall back to ADMIN_NAME, ADMIN_EMAIL,
ADMIN_PHONE and ADMIN_PASS; the role defaults to "admin" and the status to
"active". If no password is supplied, a strong random one is generated and
printed once. An existing email is an error unless --upsert is given.

  node admin.js create --name "Site Admin" --email admin@navix.local --password 'Admin@123'
  node admin.js create --role dispatcher --name "Ali" --email ali@navix.local
  node admin.js create --email admin@navix.local --upsert
`,
        list: `
node admin.js list [options]

Lists accounts and shows each plain password when an encrypted copy exists
(demo accounts are filled in automatically). Accounts with a custom password
set before this feature was added need "update --password" once.

  --role ROLE       admin | dispatcher | driver | customer | all
  --status STATUS   active | suspended | disabled | all
  --search TEXT     matches full_name, email or phone
  --limit N         default 50, max 200
  --json            output raw JSON (includes the plain password)

  node admin.js list
  node admin.js list --role driver --status active --limit 100
`,
        get: `
node admin.js get <id|email> [--json]

Shows all account fields including the plain password, plus the driver
profile when one exists. Accounts created before this feature was added have
no encrypted copy; set a new password with "update --password" to make it
viewable.
`,
        update: `
node admin.js update <id|email> [options]

At least one of --name, --email, --phone, --address, --role, --status or
--password is required. Pass --phone "" or --address "" to clear a field.
The last active admin cannot be demoted or suspended.

  node admin.js update 1 --phone 03001234567
  node admin.js update admin@navix.local --password 'NewPass@123'
`,
        delete: `
node admin.js delete <id|email> --yes

Deletes an account. Requires --yes. The last active admin and accounts that
own parcels or routes cannot be deleted; suspend those instead.
`,
    };
    return (details[topic] || general).trim() + "\n";
}

function parseArgs(argv) {
    const positional = [];
    const flags = {};
    for (let i = 0; i < argv.length; i++) {
        const token = argv[i];
        if (token === "--") {
            positional.push(...argv.slice(i + 1));
            break;
        }
        if (token.startsWith("--")) {
            const eq = token.indexOf("=");
            const key = (eq === -1 ? token.slice(2) : token.slice(2, eq)).toLowerCase();
            if (eq !== -1) {
                flags[key] = token.slice(eq + 1);
            } else if (BOOL_FLAGS.has(key)) {
                flags[key] = true;
            } else {
                if (i + 1 >= argv.length) throw new Error(`Missing value for --${key}`);
                flags[key] = argv[++i];
            }
        } else if (token.startsWith("-") && token.length > 1) {
            const key = token.slice(1).toLowerCase();
            flags[SHORT_FLAGS[key] || key] = true;
        } else {
            positional.push(token);
        }
    }
    return { command: (positional[0] || "help").toLowerCase(), target: positional[1], flags };
}

// ---------------------------------------------------------------------
// Validation / formatting helpers
// ---------------------------------------------------------------------
function assertRole(value, allowAll = false) {
    if (allowAll && value === "all") return value;
    if (!ROLES.includes(value)) {
        throw new Error(`Invalid role "${value}". Use ${ROLES.concat(allowAll ? ["all"] : []).join(", ")}.`);
    }
    return value;
}

function assertStatus(value, allowAll = false) {
    if (allowAll && value === "all") return value;
    if (!STATUSES.includes(value)) {
        throw new Error(`Invalid status "${value}". Use ${STATUSES.concat(allowAll ? ["all"] : []).join(", ")}.`);
    }
    return value;
}

function assertEmail(email) {
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) throw new Error(`Invalid email address: "${email}"`);
    return email.toLowerCase();
}

function assertPassword(password) {
    if (String(password).length < 8) throw new Error("Password must be at least 8 characters.");
    return String(password);
}

function randomPassword() {
    return "Aa1!" + crypto.randomBytes(9).toString("base64url");
}

function nullable(value) {
    if (value === undefined) return undefined;
    return value === "" || value === "null" ? null : value;
}

function formatDate(value) {
    if (!value) return "-";
    const date = value instanceof Date ? value : new Date(value);
    return Number.isNaN(date.getTime()) ? String(value) : date.toISOString().slice(0, 19).replace("T", " ");
}

function publicUser(row) {
    return {
        id: row.id,
        full_name: row.full_name,
        email: row.email,
        phone: row.phone,
        address: row.address,
        role: row.role,
        account_status: row.account_status,
        created_at: row.created_at,
    };
}

function printTable(rows, columns) {
    if (!rows.length) {
        console.log("  (none)\n");
        return;
    }
    const data = rows.map((row) =>
        columns.map((column) => {
            const value = column.get ? column.get(row) : row[column.key];
            return value === undefined || value === null || value === "" ? "-" : String(value);
        })
    );
    const widths = columns.map((column, i) =>
        Math.max(column.title.length, ...data.map((row) => row[i].length))
    );
    const render = (cells) => "  " + cells.map((cell, i) => cell.padEnd(widths[i])).join("  ");
    console.log(render(columns.map((column) => column.title)));
    console.log("  " + widths.map((width) => "-".repeat(width)).join("  "));
    data.forEach((row) => console.log(render(row)));
    console.log();
}

function printFields(pairs) {
    const width = Math.max(...pairs.map(([label]) => label.length));
    pairs.forEach(([label, value]) => {
        console.log(`  ${label.padEnd(width)} : ${value === null || value === undefined || value === "" ? "-" : value}`);
    });
    console.log();
}

function out(value, flags) {
    if (flags.json) console.log(JSON.stringify(value, null, 2));
}

async function connect() {
    let db;
    try {
        db = await mysql.createConnection(DB);
    } catch (err) {
        throw new Error(
            `Cannot connect to MySQL at ${DB.host}:${DB.port} (${err.code || err.message}). ` +
                "Check the DB_* variables and that the server is running."
        );
    }
    try {
        await ensurePasswordColumn(db);
    } catch (err) {
        await db.end();
        throw err;
    }
    return db;
}

/**
 * Adds users.password_enc on first run so the CLI can store and reveal the
 * plain password. Safe to run repeatedly.
 */
async function ensurePasswordColumn(db) {
    const [rows] = await db.query(
        `SELECT 1 FROM information_schema.columns
         WHERE table_schema = ? AND table_name = 'users' AND column_name = 'password_enc'
         LIMIT 1`,
        [DB.database]
    );
    if (rows.length) return;
    await db.query("ALTER TABLE users ADD COLUMN password_enc TEXT NULL DEFAULT NULL AFTER password_hash");
    console.log("\n  +  column users.password_enc added (enables plain password view)\n");
}

async function findUser(db, target) {
    if (!target) throw new Error("Provide a target: a numeric user id or an email address.");
    const [rows] = /^\d+$/.test(target)
        ? await db.query("SELECT * FROM users WHERE id = ?", [Number(target)])
        : await db.query("SELECT * FROM users WHERE email = ?", [target.toLowerCase()]);
    if (!rows.length) throw new Error(`No account found for "${target}".`);
    return rows[0];
}

async function guardLastActiveAdmin(db, userId, role, status) {
    if (role === "admin" && status === "active") return;
    const [admins] = await db.query("SELECT id FROM users WHERE role = 'admin' AND account_status = 'active'");
    if (admins.length === 1 && Number(admins[0].id) === Number(userId)) {
        throw new Error("Refusing to demote/suspend/delete the last active admin. Create another admin first.");
    }
}

function isDuplicateEmail(err) {
    return err && (err.code === "ER_DUP_ENTRY" || err.code === "SQLITE_CONSTRAINT");
}

// ---------------------------------------------------------------------
// Commands
// ---------------------------------------------------------------------
async function cmdCreate(flags) {
    const name = String(flags.name || process.env.ADMIN_NAME || "Site Admin").trim();
    const email = assertEmail(String(flags.email || process.env.ADMIN_EMAIL || "admin@navix.local").trim());
    const phone = nullable(flags.phone !== undefined ? String(flags.phone) : process.env.ADMIN_PHONE || null);
    const address = nullable(flags.address !== undefined ? String(flags.address) : null);
    const role = assertRole(String(flags.role || "admin").toLowerCase());
    const status = assertStatus(String(flags.status || "active").toLowerCase());
    if (!name) throw new Error("Full name cannot be empty.");

    const supplied = flags.generate_password ? "" : flags.password || process.env.ADMIN_PASS || "";
    const generated = !supplied;
    const password = assertPassword(supplied || randomPassword());
    const hash = bcrypt.hashSync(password, 10);
    const encrypted = encryptPassword(password);

    const db = await connect();
    try {
        const [existing] = await db.query("SELECT id FROM users WHERE email = ?", [email]);
        let id;
        let action;
        if (existing.length && flags.upsert) {
            await guardLastActiveAdmin(db, existing[0].id, role, status);
            await db.query(
                "UPDATE users SET full_name = ?, phone = ?, address = ?, password_hash = ?, password_enc = ?, role = ?, account_status = ? WHERE id = ?",
                [name, phone, address, hash, encrypted, role, status, existing[0].id]
            );
            id = existing[0].id;
            action = "updated";
        } else if (existing.length) {
            throw new Error(
                `An account with email "${email}" already exists (id ${existing[0].id}). ` +
                    `Use "node admin.js update ${existing[0].id}" or pass --upsert.`
            );
        } else {
            const [result] = await db.query(
                "INSERT INTO users (full_name, email, phone, address, password_hash, password_enc, role, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [name, email, phone, address, hash, encrypted, role, status]
            );
            id = result.insertId;
            action = "created";
        }
        const user = await findUser(db, id);
        if (flags.json) {
            out({ ok: true, action, id, email, role, account_status: status, password: generated ? password : undefined }, flags);
        } else {
            console.log(`\n  +  account ${action} (id ${id})\n`);
            printFields([
                ["Name", name],
                ["Email", email],
                ["Role", role],
                ["Status", status],
                ["Password", generated ? `${password}  (generated - save it now)` : password],
            ]);
        }
    } catch (err) {
        if (isDuplicateEmail(err)) throw new Error(`Email "${email}" is already in use by another account.`);
        throw err;
    } finally {
        await db.end();
    }
}

async function cmdList(flags) {
    const where = [];
    const params = [];
    if (flags.role !== undefined) {
        const role = assertRole(String(flags.role).toLowerCase(), true);
        if (role !== "all") {
            where.push("role = ?");
            params.push(role);
        }
    }
    if (flags.status !== undefined) {
        const status = assertStatus(String(flags.status).toLowerCase(), true);
        if (status !== "all") {
            where.push("account_status = ?");
            params.push(status);
        }
    }
    if (flags.search !== undefined) {
        const like = `%${flags.search}%`;
        where.push("(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)");
        params.push(like, like, like);
    }
    let limit = 50;
    if (flags.limit !== undefined) {
        limit = Number(flags.limit);
        if (!Number.isInteger(limit) || limit < 1 || limit > 200) throw new Error("--limit must be an integer between 1 and 200.");
    }
    const sql =
        "SELECT id, full_name, email, phone, role, account_status, password_hash, password_enc, created_at FROM users " +
        (where.length ? `WHERE ${where.join(" AND ")} ` : "") +
        `ORDER BY id LIMIT ${limit}`;

    const db = await connect();
    try {
        const [rows] = await db.query(sql, params);
        for (const row of rows) {
            row.password = await revealPassword(db, row);
        }
        if (flags.json) {
            out(rows.map((row) => ({ ...publicUser(row), password: row.password })), flags);
            return;
        }
        console.log(`\n  Accounts (${rows.length}${limit < 200 && rows.length === limit ? " or more" : ""})\n`);
        printTable(rows, [
            { title: "ID", key: "id" },
            { title: "Name", key: "full_name" },
            { title: "Email", key: "email" },
            { title: "Phone", key: "phone" },
            { title: "Role", key: "role" },
            { title: "Status", key: "account_status" },
            { title: "Password", get: (row) => row.password || "-" },
            { title: "Created", get: (row) => formatDate(row.created_at) },
        ]);
    } finally {
        await db.end();
    }
}

async function cmdGet(target, flags) {
    const db = await connect();
    try {
        const user = await findUser(db, target);
        const password = await revealPassword(db, user);
        const [drivers] = await db.query(
            "SELECT license_number, availability, capacity FROM drivers WHERE user_id = ?",
            [user.id]
        );
        if (flags.json) {
            out({ ...publicUser(user), password, driver: drivers[0] || null }, flags);
            return;
        }
        console.log("\n  Account\n");
        printFields([
            ["ID", user.id],
            ["Name", user.full_name],
            ["Email", user.email],
            ["Phone", user.phone],
            ["Address", user.address],
            ["Role", user.role],
            ["Status", user.account_status],
            ["Created", formatDate(user.created_at)],
            [
                "Password",
                password ||
                    (user.password_enc
                        ? "(cannot decrypt - the password key is missing or changed)"
                        : "(not stored - use 'update --password' to set a viewable password)"),
            ],
        ]);
        if (drivers.length) {
            console.log("  Driver profile\n");
            printFields([
                ["License", drivers[0].license_number],
                ["Availability", drivers[0].availability],
                ["Capacity", drivers[0].capacity],
            ]);
        }
    } finally {
        await db.end();
    }
}

async function cmdUpdate(target, flags) {
    const sets = [];
    const params = [];
    for (const [flag, column] of Object.entries(UPDATE_MAP)) {
        if (flags[flag] === undefined) continue;
        let value = String(flags[flag]);
        if (flag === "email") value = assertEmail(value.trim());
        if (flag === "name" && !value.trim()) throw new Error("Full name cannot be empty.");
        if (flag === "role") value = assertRole(value.toLowerCase());
        if (flag === "status") value = assertStatus(value.toLowerCase());
        if (["phone", "address"].includes(flag)) value = nullable(value);
        sets.push(`${column} = ?`);
        params.push(value);
    }
    if (flags.password !== undefined) {
        const password = assertPassword(flags.password);
        sets.push("password_hash = ?");
        params.push(bcrypt.hashSync(password, 10));
        sets.push("password_enc = ?");
        params.push(encryptPassword(password));
    }
    if (!sets.length) {
        throw new Error("Nothing to update. Pass --name, --email, --phone, --address, --role, --status or --password.");
    }

    const db = await connect();
    try {
        const user = await findUser(db, target);
        const nextRole = flags.role ? String(flags.role).toLowerCase() : user.role;
        const nextStatus = flags.status ? String(flags.status).toLowerCase() : user.account_status;
        await guardLastActiveAdmin(db, user.id, nextRole, nextStatus);
        try {
            await db.query(`UPDATE users SET ${sets.join(", ")} WHERE id = ?`, [...params, user.id]);
        } catch (err) {
            if (isDuplicateEmail(err)) throw new Error(`Email "${flags.email}" is already in use by another account.`);
            throw err;
        }
        const updated = await findUser(db, user.id);
        if (flags.json) {
            out({ ok: true, id: updated.id, ...publicUser(updated) }, flags);
        } else {
            console.log(`\n  ~  account ${updated.id} updated\n`);
            printFields([
                ["Name", updated.full_name],
                ["Email", updated.email],
                ["Phone", updated.phone],
                ["Address", updated.address],
                ["Role", updated.role],
                ["Status", updated.account_status],
            ]);
        }
    } finally {
        await db.end();
    }
}

async function cmdDelete(target, flags) {
    if (!flags.yes) {
        throw new Error("Delete needs confirmation. Review it with 'get' first, then add --yes (or -y).");
    }
    const db = await connect();
    try {
        const user = await findUser(db, target);
        await guardLastActiveAdmin(db, user.id, "customer", "disabled");
        const [refs] = await db.query(
            `SELECT
                (SELECT COUNT(*) FROM parcels WHERE customer_id = ?) AS parcels,
                (SELECT COUNT(*) FROM routes WHERE dispatcher_id = ?) AS routes`,
            [user.id, user.id]
        );
        const owned = [];
        if (refs[0].parcels) owned.push(`${refs[0].parcels} parcel(s)`);
        if (refs[0].routes) owned.push(`${refs[0].routes} route(s)`);
        if (owned.length) {
            throw new Error(`Cannot delete account ${user.id}: it owns ${owned.join(" and ")}. Reassign them or set --status suspended instead.`);
        }
        await db.query("DELETE FROM users WHERE id = ?", [user.id]);
        if (flags.json) {
            out({ ok: true, deleted: user.id, email: user.email }, flags);
        } else {
            console.log(`\n  -  account ${user.id} (${user.email}) deleted\n`);
        }
    } finally {
        await db.end();
    }
}

// ---------------------------------------------------------------------
// Interactive mode (used when the script is run without arguments)
// ---------------------------------------------------------------------
async function ask(rl, question, defaultValue = "") {
    const suffix = defaultValue ? ` [${defaultValue}]` : "";
    const answer = await rl.question(`  ${question}${suffix}: `);
    if (answer === null) throw new Error("Input closed.");
    return answer.trim();
}

async function askTarget(rl, action) {
    const target = await ask(rl, `${action} - user id or email`);
    if (!target) throw new Error("A target is required.");
    return target;
}

async function loadUser(target) {
    const db = await connect();
    try {
        return await findUser(db, target);
    } finally {
        await db.end();
    }
}

async function askCreate(rl) {
    const flags = {
        name: await ask(rl, "Full name", process.env.ADMIN_NAME || "Site Admin"),
        email: await ask(rl, "Email", process.env.ADMIN_EMAIL || "admin@navix.local"),
        phone: await ask(rl, "Phone (blank = none)", process.env.ADMIN_PHONE || ""),
        address: await ask(rl, "Address (blank = none)"),
        role: await ask(rl, "Role (admin/dispatcher/driver/customer)", "admin"),
        status: await ask(rl, "Status (active/suspended/disabled)", "active"),
    };
    const password = await ask(rl, "Password (blank = generate)");
    if (password) flags.password = password;
    else flags.generate_password = true;
    await cmdCreate(flags);
}

async function askList(rl) {
    const flags = { limit: (await ask(rl, "Limit", "50")) || "50" };
    const role = await ask(rl, "Role (blank = all)");
    const status = await ask(rl, "Status (blank = all)");
    const search = await ask(rl, "Search text (blank = none)");
    if (role) flags.role = role;
    if (status) flags.status = status;
    if (search) flags.search = search;
    await cmdList(flags);
}

async function askUpdate(rl) {
    const user = await loadUser(await askTarget(rl, "Update account"));
    console.log(`\n  Editing: ${user.full_name} <${user.email}> (id ${user.id})\n`);
    const flags = {};

    const name = await ask(rl, "Full name (blank = keep)", user.full_name);
    if (name && name !== user.full_name) flags.name = name;
    const email = await ask(rl, "Email (blank = keep)", user.email);
    if (email && email !== user.email) flags.email = email;
    const phone = await ask(rl, "Phone (blank = keep, '-' = clear)", user.phone || "");
    if (phone === "-") flags.phone = "";
    else if (phone && phone !== user.phone) flags.phone = phone;
    const address = await ask(rl, "Address (blank = keep, '-' = clear)", user.address || "");
    if (address === "-") flags.address = "";
    else if (address && address !== user.address) flags.address = address;
    const role = await ask(rl, "Role (blank = keep)", user.role);
    if (role && role !== user.role) flags.role = role;
    const status = await ask(rl, "Status (blank = keep)", user.account_status);
    if (status && status !== user.account_status) flags.status = status;
    const password = await ask(rl, "New password (blank = keep)");
    if (password) flags.password = password;

    await cmdUpdate(String(user.id), flags);
}

async function askDelete(rl) {
    const user = await loadUser(await askTarget(rl, "Delete account"));
    console.log("\n  About to delete:\n");
    printFields([
        ["ID", user.id],
        ["Name", user.full_name],
        ["Email", user.email],
        ["Role", user.role],
        ["Status", user.account_status],
    ]);
    const confirm = await ask(rl, 'Type "yes" to confirm');
    if (confirm.toLowerCase() !== "yes") {
        console.log("\n  Cancelled.\n");
        return;
    }
    await cmdDelete(String(user.id), { yes: true });
}

async function interactive() {
    // A small line queue keeps piped input working too (readline.question
    // otherwise drops lines buffered in the same chunk on non-TTY stdin).
    const input = readline.createInterface({ input: process.stdin, output: process.stdout });
    const lines = [];
    let pending = null;
    input.on("line", (line) => {
        if (pending) {
            const resolve = pending;
            pending = null;
            resolve(line);
        } else {
            lines.push(line);
        }
    });
    input.on("close", () => {
        if (pending) {
            const resolve = pending;
            pending = null;
            resolve(null);
        }
    });
    const rl = {
        question(text) {
            process.stdout.write(text);
            if (lines.length) return Promise.resolve(lines.shift());
            return new Promise((resolve) => {
                pending = resolve;
            });
        },
        close() {
            input.close();
        },
    };

    console.log(`
  ==================================================
   Navix / RouteWise  -  Account CLI
  ==================================================
   1) Create account
   2) List accounts
   3) View account
   4) Update account
   5) Delete account
   0) Exit
`);
    try {
        while (true) {
            const choice = await ask(rl, "Choose an option", "0");
            if (!["0", "1", "2", "3", "4", "5"].includes(choice)) {
                console.log("  Please enter a number from 0 to 5.\n");
                continue;
            }
            if (choice === "0") break;
            try {
                if (choice === "1") await askCreate(rl);
                if (choice === "2") await askList(rl);
                if (choice === "3") await cmdGet(await askTarget(rl, "View account"), {});
                if (choice === "4") await askUpdate(rl);
                if (choice === "5") await askDelete(rl);
            } catch (err) {
                console.error(`\n  Error: ${err.message}\n`);
            }
            await ask(rl, "Press Enter to return to the menu");
        }
    } catch (err) {
        if (err.message !== "Input closed.") throw err;
    } finally {
        rl.close();
        console.log("\n  Bye.\n");
    }
}

// ---------------------------------------------------------------------
// Entry point
// ---------------------------------------------------------------------
async function run(argv) {
    try {
        if (!argv.length) {
            await interactive();
            return;
        }
        const { command, target, flags } = parseArgs(argv);
        if (flags.help || command === "help") {
            process.stdout.write(usage(command === "help" ? target : command));
            return;
        }
        switch (command) {
            case "create":
                await cmdCreate(flags);
                break;
            case "list":
                await cmdList(flags);
                break;
            case "get":
                await cmdGet(target, flags);
                break;
            case "update":
                await cmdUpdate(target, flags);
                break;
            case "delete":
                await cmdDelete(target, flags);
                break;
            default:
                throw new Error(`Unknown command "${command}". Run "node admin.js help".`);
        }
    } catch (err) {
        console.error(`\n  Error: ${err.message}\n`);
        process.exitCode = 1;
    }
}

module.exports = { run };

if (require.main === module) run(process.argv.slice(2));
