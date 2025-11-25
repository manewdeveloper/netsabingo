#!/usr/bin/env python3
"""
Test script for admin handlers - Real-time data retrieval
"""

import sys
import os
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

from admin_handlers_new import (
    get_dashboard_overview,
    get_active_games_list,
    get_live_draws_info,
    get_user_statistics_report,
    get_transaction_report,
    get_game_performance_report,
    get_recent_winners_list,
    get_system_health_status
)

def test_all_handlers():
    """Test all admin handler functions"""
    print("Testing Admin Handlers - Real-time Data Retrieval\n")

    handlers = [
        ("Dashboard Overview", get_dashboard_overview),
        ("Active Games", get_active_games_list),
        ("Live Draws", get_live_draws_info),
        ("User Statistics", get_user_statistics_report),
        ("Transaction Report", get_transaction_report),
        ("Game Performance", get_game_performance_report),
        ("Recent Winners", get_recent_winners_list),
        ("System Health", get_system_health_status)
    ]

    results = {}

    for name, handler_func in handlers:
        print(f"Testing {name}...")
        try:
            result = handler_func()
            if result and len(result) > 50:  # Check if we got meaningful data
                print(f"[SUCCESS] {name}: SUCCESS ({len(result)} chars)")
                results[name] = "SUCCESS"
            else:
                print(f"[WARNING] {name}: LIMITED DATA ({len(result) if result else 0} chars)")
                results[name] = "LIMITED"
        except Exception as e:
            print(f"[FAILED] {name}: FAILED - {e}")
            results[name] = f"FAILED: {e}"

    print("\n" + "="*50)
    print("TEST RESULTS SUMMARY")
    print("="*50)

    success_count = 0
    total_count = len(results)

    for name, status in results.items():
        status_icon = "[OK]" if status == "SUCCESS" else "[WARN]" if status == "LIMITED" else "[FAIL]"
        print(f"{status_icon} {name}: {status}")
        if status == "SUCCESS":
            success_count += 1

    print(f"\nOverall: {success_count}/{total_count} handlers working correctly")

    if success_count == total_count:
        print("ALL HANDLERS ARE FUNCTIONAL!")
    elif success_count >= total_count * 0.8:
        print("MOST HANDLERS ARE WORKING - MINOR ISSUES")
    else:
        print("SOME HANDLERS NEED ATTENTION")

    return results

def test_individual_handler_samples():
    """Test individual handlers and show sample output"""
    print("\n" + "="*50)
    print("SAMPLE OUTPUT FROM HANDLERS")
    print("="*50)

    # Test dashboard overview
    print("\n1. DASHBOARD OVERVIEW SAMPLE:")
    print("-" * 30)
    try:
        overview = get_dashboard_overview()
        if overview:
            # Show first 500 characters
            print(overview[:500] + "..." if len(overview) > 500 else overview)
        else:
            print("No data available")
    except Exception as e:
        print(f"Error: {e}")

    # Test active games
    print("\n2. ACTIVE GAMES SAMPLE:")
    print("-" * 30)
    try:
        games = get_active_games_list()
        if games:
            print(games[:300] + "..." if len(games) > 300 else games)
        else:
            print("No active games")
    except Exception as e:
        print(f"Error: {e}")

    # Test system health
    print("\n3. SYSTEM HEALTH SAMPLE:")
    print("-" * 30)
    try:
        health = get_system_health_status()
        if health:
            print(health)
        else:
            print("Health check failed")
    except Exception as e:
        print(f"Error: {e}")

if __name__ == "__main__":
    try:
        # Run comprehensive tests
        results = test_all_handlers()

        # Show sample outputs
        test_individual_handler_samples()

        print("\n" + "="*50)
        print("ADMIN HANDLERS TEST COMPLETED")
        print("="*50)

    except Exception as e:
        print(f"Test failed with error: {e}")
        import traceback
        traceback.print_exc()