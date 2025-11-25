#!/usr/bin/env python3
# Simple authentication test
import sys
from admin_database import authenticate_admin_user

try:
    result = authenticate_admin_user('admin', 'cherean123')
    with open('auth_test_result.txt', 'w') as f:
        f.write(f'Authentication result: {result}\n')
        if result:
            f.write('SUCCESS: Admin login should work!\n')
        else:
            f.write('FAILED: Admin login will not work\n')
    print(f'Authentication result: {result}')
except Exception as e:
    with open('auth_test_result.txt', 'w') as f:
        f.write(f'ERROR: {e}\n')
    print(f'ERROR: {e}')