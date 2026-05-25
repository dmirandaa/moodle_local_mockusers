# local_mockusers — Mock User Generator for Moodle

Local plugin for Moodle 3.8+ that exposes a **Web Service** to create fictitious users in bulk, with unique names, valid email addresses and, optionally, valid Brazilian CPFs assigned to a custom profile field.

---

## Requirements

| Item   | Minimum version |
| ------ | --------------- |
| Moodle | 3.8             |
| PHP    | 7.2             |

---

## Installation

1. Copy the `local/mockusers/` folder into the `local/` directory of your Moodle installation:

   ```
   /path/to/moodle/local/mockusers/
   ```

2. Create the configuration file from the example included in the repository:

   ```bash
   cp local/mockusers/.env.example local/mockusers/.env
   ```

   Open the `.env` file and adjust the values as needed (see the [Configuration via `.env`](#configuration-via-env) section).

3. Log in to Moodle as an administrator and go to:
   **Site administration → Notifications**
   Run the database upgrade when prompted.

4. Enable Web Services at:
   **Site administration → Plugins → Web services → Overview**
   Follow the setup wizard to enable REST and/or SOAP.

5. Create an access token at:
   **Site administration → Server → Web services → Manage tokens**
   - Select the **Mock User Generator Service** service
   - Choose the administrator user (or a user with the `moodle/user:create` capability)
   - Copy the generated token

---

## Web Service Function

### `local_mockusers_create_mock_users`

Creates a batch of fictitious users with unique full names and exclusive email addresses.

#### Parameters

| Parameter  | Type    | Required | Default | Description                                                                                                                                                                                        |
| ---------- | ------- | -------- | ------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `quantity` | integer | Yes      | —       | Number of users to create. Value between **1** and **500**.                                                                                                                                        |
| `add_cpf`  | boolean | No       | `0`     | If `1`, checks whether the custom profile field defined in `CPF_FIELD_SHORTNAME` (`.env` file) exists and, if so, assigns a valid Brazilian CPF (digits only) to each created user.                |
| `courseid` | integer | No       | `0`     | ID of an existing course. When provided (value > 0), each created user is enrolled in that course as a **student** via manual enrolment.                                                           |
| `groupid`  | integer | No       | `0`     | ID of an existing group **within the course** specified in `courseid`. When provided, each enrolled user is also added to this group. Requires a valid `courseid`; otherwise an error is returned. |

#### Return

Array of objects, one per created user:

| Field                | Type    | Description                                                                                                                 |
| -------------------- | ------- | --------------------------------------------------------------------------------------------------------------------------- |
| `id`                 | integer | Moodle internal user ID.                                                                                                    |
| `username`           | text    | Generated username (e.g. `alice.smith.4f9b2e1a`).                                                                           |
| `firstname`          | text    | First name.                                                                                                                 |
| `lastname`           | text    | Last name.                                                                                                                  |
| `email`              | text    | Unique fake email address (e.g. `alice.smith.4f9b2e1a@mockmail.example.com`).                                               |
| `cpf`                | text    | CPF assigned to the user (digits only, e.g. `12345678909`). Empty if `add_cpf=0` or if the profile field does not exist.    |
| `enrolled_in_course` | boolean | `true` if the user was successfully enrolled in the specified course. `false` (or absent) when `courseid` was not provided. |
| `added_to_group`     | boolean | `true` if the user was successfully added to the specified group. `false` (or absent) when `groupid` was not provided.      |

---

## REST Call Examples

Replace `YOUR_TOKEN` with the token generated during installation and `YOUR_MOODLE` with the base URL of your installation.

### 1. Create 10 users without CPF

**GET**

```
https://YOUR_MOODLE/webservice/rest/server.php
  ?wstoken=YOUR_TOKEN
  &wsfunction=local_mockusers_create_mock_users
  &moodlewsrestformat=json
  &quantity=10
```

**cURL**

```bash
curl -G "https://YOUR_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=YOUR_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=10"
```

**Expected response**

```json
[
  {
    "id": 42,
    "username": "alice.smith.4f9b2e1a",
    "firstname": "Alice",
    "lastname": "Smith",
    "email": "alice.smith.4f9b2e1a@mockmail.example.com",
    "cpf": ""
  },
  {
    "id": 43,
    "username": "bob.johnson.7c3d1fa2",
    "firstname": "Bob",
    "lastname": "Johnson",
    "email": "bob.johnson.7c3d1fa2@mockmail.example.com",
    "cpf": ""
  }
]
```

---

### 2. Create 5 users with CPF (profile field must exist)

**GET**

```
https://YOUR_MOODLE/webservice/rest/server.php
  ?wstoken=YOUR_TOKEN
  &wsfunction=local_mockusers_create_mock_users
  &moodlewsrestformat=json
  &quantity=5
  &add_cpf=1
```

**cURL**

```bash
curl -G "https://YOUR_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=YOUR_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=5" \
  --data-urlencode "add_cpf=1"
```

**Expected response**

```json
[
  {
    "id": 50,
    "username": "carol.williams.a1b2c3d4",
    "firstname": "Carol",
    "lastname": "Williams",
    "email": "carol.williams.a1b2c3d4@mockmail.example.com",
    "cpf": "04765893021"
  },
  {
    "id": 51,
    "username": "david.brown.e5f6a7b8",
    "firstname": "David",
    "lastname": "Brown",
    "email": "david.brown.e5f6a7b8@mockmail.example.com",
    "cpf": "93827461054"
  }
]
```

> **Note:** if the profile field configured in `CPF_FIELD_SHORTNAME` (`.env`) is not registered in Moodle, the `cpf` field will be returned as an empty string and no error will be thrown.

---

### 3. Call via POST (form-data format)

```bash
curl -X POST "https://YOUR_MOODLE/webservice/rest/server.php" \
  -d "wstoken=YOUR_TOKEN" \
  -d "wsfunction=local_mockusers_create_mock_users" \
  -d "moodlewsrestformat=json" \
  -d "quantity=20" \
  -d "add_cpf=1"
```

---

### 4. Create 3 users and enrol them in a course

**GET**

```
https://YOUR_MOODLE/webservice/rest/server.php
  ?wstoken=YOUR_TOKEN
  &wsfunction=local_mockusers_create_mock_users
  &moodlewsrestformat=json
  &quantity=3
  &courseid=5
```

**cURL**

```bash
curl -G "https://YOUR_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=YOUR_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=3" \
  --data-urlencode "courseid=5"
```

**Expected response**

```json
[
  {
    "id": 60,
    "username": "grace.miller.1a2b3c4d",
    "firstname": "Grace",
    "lastname": "Miller",
    "email": "grace.miller.1a2b3c4d@mockmail.example.com",
    "cpf": "",
    "enrolled_in_course": true
  }
]
```

> **Note:** the course must have the **manual** enrolment method enabled. Otherwise, the service will return an error stating that no manual enrolment instance was found.

---

### 5. Create 3 users with CPF and enrol them in a course

```bash
curl -G "https://YOUR_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=YOUR_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=3" \
  --data-urlencode "add_cpf=1" \
  --data-urlencode "courseid=5"
```

---

### 6. Create 5 users, enrol them in a course and add them to a group

**cURL**

```bash
curl -G "https://YOUR_MOODLE/webservice/rest/server.php" \
  --data-urlencode "wstoken=YOUR_TOKEN" \
  --data-urlencode "wsfunction=local_mockusers_create_mock_users" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "quantity=5" \
  --data-urlencode "courseid=5" \
  --data-urlencode "groupid=3"
```

**Expected response**

```json
[
  {
    "id": 70,
    "username": "hank.davis.2d3e4f5a",
    "firstname": "Hank",
    "lastname": "Davis",
    "email": "hank.davis.2d3e4f5a@mockmail.example.com",
    "cpf": "",
    "enrolled_in_course": true,
    "added_to_group": true
  }
]
```

> **Note:** `groupid` can only be used together with a valid `courseid`. The group must belong to the specified course; otherwise, the service will return an invalid parameter error.

---

## Configuration via `.env`

The name of the profile field used to store the CPF is configurable through the `.env` file located at the plugin root (`local/mockusers/.env`).

### Available keys

| Key                   | Default      | Description                                                         |
| --------------------- | ------------ | ------------------------------------------------------------------- |
| `CPF_FIELD_SHORTNAME` | `nationalId` | Shortname of the custom profile field where the CPF will be stored. |

### `.env` example

```dotenv
# local_mockusers configuration
CPF_FIELD_SHORTNAME=nationalId
```

Change the value if your site uses a different shortname for the CPF field. If the `.env` file does not exist or the key is omitted, the default value `nationalId` will be used automatically.

> **Security:** the `.env` file **must not be web-accessible**. Make sure your server (Apache/Nginx) is configured to block access to files starting with `.` or add the rule to `.htaccess`:
>
> ```apache
> <Files ".env">
>     Require all denied
> </Files>
> ```
>
> Also add `.env` to your `.gitignore` to avoid committing the file.

---

## CPF Profile Field

For CPF assignment to work, the custom profile field must be created before calling the Web Service. The shortname must match the value of `CPF_FIELD_SHORTNAME` defined in `.env` (default: `nationalId`). Follow the steps below:

1. Go to **Site administration → Users → User profile fields → Create a new profile field**.
2. Choose the type **Text input**.
3. Fill in:
   - **Short name:** the value defined in `CPF_FIELD_SHORTNAME` in `.env` (default: `nationalId`)
   - **Name:** `CPF` (or any desired label)
4. Save the field.

From this point on, every call with `add_cpf=1` will store a unique, mathematically valid CPF in this field for each created user.

---

## Security Notes

- The service requires the `moodle/user:create` capability. Never share the token with unauthorised users.
- Generated emails use the reserved domain `@mockmail.example.com` (RFC 2606) — they are syntactically valid but never deliver real messages.
- Generated CPFs are mathematically valid (official Receita Federal algorithm) but are fictitious and do not correspond to any CPF registered with a public authority.
- The default password assigned to all mock users is `MockPass1!`. It is recommended to change or disable these accounts after testing.

---

## Licence

GNU General Public License v3 or later — see <https://www.gnu.org/licenses/>.
