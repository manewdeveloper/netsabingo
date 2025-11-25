#!/usr/bin/env python3
# Final test of admin authentication
import sys
from admin_database import authenticate_admin_user

try:
    # Test authentication
    result = authenticate_admin_user('admin', 'cherean123')
    print(f'Authentication result: {result}')

    if result:
        print('✅ SUCCESS: Admin authentication is working!')
        sys.exit(0)
    else:
        print('❌ FAILED: Admin authentication failed')
        sys.exit(1)

except Exception as e:
    print(f'❌ ERROR: {e}')
    sys.exit(1)