#!/usr/bin/env python3
# Test admin authentication
import mysql.connector
from config.settings import DB_HOST, DB_USER, DB_PASSWORD, DB_NAME

def test_auth():
    try:
        # Test database connection
        conn = mysql.connector.connect(
            host=DB_HOST,
            user=DB_USER,
            password=DB_PASSWORD,
            database=DB_NAME
        )
        print("Database connection successful")

        cursor = conn.cursor(dictionary=True)

        # Check admin user
        cursor.execute("""
            SELECT id, username, password_hash, role, is_admin, status
            FROM users
            WHERE username = %s AND (role IN ('admin', 'superadmin') OR is_admin = 1) AND status = 'active'
        """, ('admin',))

        user = cursor.fetchone()

        if user:
            print(f"Admin user found: {user['username']}")
            print(f"Role: {user['role']}, is_admin: {user['is_admin']}")

            # Test password verification
            import subprocess
            password = 'cherean123'
            php_code = f'<?php if (password_verify("{password}", "{user["password_hash"]}")) {{ echo "true"; }} else {{ echo "false"; }} ?>'
            result = subprocess.run(['C:\\xampp\\php\\php.exe', '-r', php_code], capture_output=True, text=True)
            auth_result = result.stdout.strip() == 'true'

            print(f"Password verification result: {auth_result}")

            if auth_result:
                print("✅ AUTHENTICATION SUCCESSFUL!")
                return True
            else:
                print("❌ Password verification failed")
                return False
        else:
            print("❌ Admin user not found in database")
            return False

        conn.close()

    except Exception as e:
        print(f"❌ Error: {e}")
        return False

if __name__ == "__main__":
    test_auth()