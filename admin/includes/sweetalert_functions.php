<?php
/**
 * SweetAlert Integration Functions for NetSA Bingo Admin
 * Provides standardized SweetAlert dialogs for all admin operations
 */

// ============================================================================
// GAME MANAGEMENT SWEETALERT FUNCTIONS
// ============================================================================

/**
 * Generate SweetAlert confirmation for game deletion
 */
function getGameDeleteScript(): string {
    return "
<script>
function deleteGame(gameId, gameName) {
    Swal.fire({
        title: 'Delete Game',
        html: 'Are you sure you want to delete <strong>' + gameName + '</strong>?<br><br>This action will permanently remove:<br>• All game data<br>• Player records<br>• Card history<br>• Timer information<br><br><span class=\"text-danger\">This cannot be undone!</span>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Delete Game',
        cancelButtonText: 'Cancel',
        showLoaderOnConfirm: true,
        preConfirm: function() {
            return fetch('ajax/delete_game.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'game_id=' + gameId
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Deleted!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

/**
 * Generate SweetAlert for game creation
 */
function getGameCreateScript(): string {
    return "
<script>
function createGame() {
    Swal.fire({
        title: 'Create New Game',
        html: `
            <form id='createGameForm' class='text-start'>
                <div class='mb-3'>
                    <label class='form-label'>Game Name</label>
                    <input type='text' id='gameName' class='form-control' placeholder='Enter game name' required>
                </div>
                <div class='row'>
                    <div class='col-md-6 mb-3'>
                        <label class='form-label'>Ticket Price (ETB)</label>
                        <input type='number' id='ticketPrice' class='form-control' step='0.01' min='1' value='10' required>
                    </div>
                    <div class='col-md-6 mb-3'>
                        <label class='form-label'>Max Players</label>
                        <input type='number' id='maxPlayers' class='form-control' min='2' max='1000' value='100' required>
                    </div>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Game Description</label>
                    <textarea id='gameDescription' class='form-control' rows='3' placeholder='Optional game description'></textarea>
                </div>
            </form>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Create Game',
        cancelButtonText: 'Cancel',
        preConfirm: function() {
            const name = document.getElementById('gameName').value;
            const price = document.getElementById('ticketPrice').value;
            const maxPlayers = document.getElementById('maxPlayers').value;
            const description = document.getElementById('gameDescription').value;
            
            if (!name || !price || !maxPlayers) {
                Swal.showValidationMessage('Please fill in all required fields');
                return false;
            }
            
            return fetch('ajax/create_game.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'name=' + encodeURIComponent(name) + '&ticket_price=' + price + '&max_players=' + maxPlayers + '&description=' + encodeURIComponent(description)
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Success!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

/**
 * Generate SweetAlert for game editing
 */
function getGameEditScript(): string {
    return "
<script>
function editGame(gameId) {
    // Fetch game data first
    fetch('ajax/get_game.php?id=' + gameId)
    .then(response => response.json())
    .then(game => {
        if (game.success) {
            Swal.fire({
                title: 'Edit Game',
                html: `
                    <form id='editGameForm' class='text-start'>
                        <div class='mb-3'>
                            <label class='form-label'>Game Name</label>
                            <input type='text' id='editGameName' class='form-control' value='` + game.data.name + `' required>
                        </div>
                        <div class='row'>
                            <div class='col-md-6 mb-3'>
                                <label class='form-label'>Ticket Price (ETB)</label>
                                <input type='number' id='editTicketPrice' class='form-control' step='0.01' min='1' value='` + game.data.ticket_price + `' required>
                            </div>
                            <div class='col-md-6 mb-3'>
                                <label class='form-label'>Max Players</label>
                                <input type='number' id='editMaxPlayers' class='form-control' min='2' max='1000' value='` + game.data.max_players + `' required>
                            </div>
                        </div>
                        <div class='mb-3'>
                            <label class='form-label'>Status</label>
                            <select id='editStatus' class='form-select'>
                                <option value='waiting' ` + (game.data.status === 'waiting' ? 'selected' : '') + `>Waiting</option>
                                <option value='playing' ` + (game.data.status === 'playing' ? 'selected' : '') + `>Playing</option>
                                <option value='paused' ` + (game.data.status === 'paused' ? 'selected' : '') + `>Paused</option>
                                <option value='none' ` + (game.data.status === 'none' ? 'selected' : '') + `>Completed</option>
                            </select>
                        </div>
                    </form>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Update Game',
                cancelButtonText: 'Cancel',
                preConfirm: function() {
                    const name = document.getElementById('editGameName').value;
                    const price = document.getElementById('editTicketPrice').value;
                    const maxPlayers = document.getElementById('editMaxPlayers').value;
                    const status = document.getElementById('editStatus').value;
                    
                    if (!name || !price || !maxPlayers) {
                        Swal.showValidationMessage('Please fill in all required fields');
                        return false;
                    }
                    
                    return fetch('ajax/update_game.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'game_id=' + gameId + '&name=' + encodeURIComponent(name) + '&ticket_price=' + price + '&max_players=' + maxPlayers + '&status=' + status
                    })
                    .then(response => response.json())
                    .catch(error => {
                        Swal.showValidationMessage('Request failed: ' + error);
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    if (result.value.success) {
                        Swal.fire({
                            title: 'Updated!',
                            text: result.value.message,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', result.value.message, 'error');
                    }
                }
            });
        } else {
            Swal.fire('Error', 'Failed to load game data', 'error');
        }
    })
    .catch(error => {
        Swal.fire('Error', 'Request failed: ' + error, 'error');
    });
}
</script>";
}

// ============================================================================
// USER MANAGEMENT SWEETALERT FUNCTIONS
// ============================================================================

/**
 * Generate SweetAlert for user creation
 */
function getUserCreateScript(): string {
    return "
<script>
function createUser() {
    Swal.fire({
        title: 'Create New User',
        html: `
            <form id='createUserForm' class='text-start'>
                <div class='row'>
                    <div class='col-md-6 mb-3'>
                        <label class='form-label'>Username</label>
                        <input type='text' id='username' class='form-control' placeholder='Enter username' required>
                    </div>
                    <div class='col-md-6 mb-3'>
                        <label class='form-label'>Email</label>
                        <input type='email' id='email' class='form-control' placeholder='Enter email' required>
                    </div>
                </div>
                <div class='row'>
                    <div class='col-md-6 mb-3'>
                        <label class='form-label'>Password</label>
                        <input type='password' id='password' class='form-control' placeholder='Enter password' required>
                    </div>
                    <div class='col-md-6 mb-3'>
                        <label class='form-label'>Role</label>
                        <select id='role' class='form-select' required>
                            <option value=''>Select Role</option>
                            <option value='user'>User</option>
                            <option value='admin'>Admin</option>
                            <option value='superadmin'>Super Admin</option>
                        </select>
                    </div>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Initial Balance (ETB)</label>
                    <input type='number' id='initialBalance' class='form-control' step='0.01' min='0' value='0'>
                </div>
            </form>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Create User',
        cancelButtonText: 'Cancel',
        preConfirm: function() {
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const role = document.getElementById('role').value;
            const balance = document.getElementById('initialBalance').value;
            
            if (!username || !email || !password || !role) {
                Swal.showValidationMessage('Please fill in all required fields');
                return false;
            }
            
            return fetch('ajax/create_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'username=' + encodeURIComponent(username) + '&email=' + encodeURIComponent(email) + '&password=' + encodeURIComponent(password) + '&role=' + role + '&initial_balance=' + balance
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Success!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

/**
 * Generate SweetAlert for user deletion
 */
function getUserDeleteScript(): string {
    return "
<script>
function deleteUser(userId, username) {
    Swal.fire({
        title: 'Delete User',
        html: 'Are you sure you want to delete <strong>' + username + '</strong>?<br><br>This will remove:<br>• User account<br>• Wallet balance<br>• Transaction history<br>• Game participation<br><br><span class=\"text-danger\">This cannot be undone!</span>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Delete User',
        cancelButtonText: 'Cancel',
        showLoaderOnConfirm: true,
        preConfirm: function() {
            return fetch('ajax/delete_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'user_id=' + userId
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Deleted!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

/**
 * Generate SweetAlert for wallet balance update
 */
function getWalletUpdateScript(): string {
    return "
<script>
function updateWallet(userId, username, currentBalance) {
    Swal.fire({
        title: 'Update Wallet Balance',
        html: `
            <form id='walletForm' class='text-start'>
                <div class='mb-3'>
                    <label class='form-label'>User: <strong>` + username + `</strong></label>
                    <div class='text-muted'>Current Balance: ETB ` + currentBalance + `</div>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Operation Type</label>
                    <select id='operationType' class='form-select' onchange='updateWalletLabel()'>
                        <option value='add'>Add Funds</option>
                        <option value='subtract'>Subtract Funds</option>
                    </select>
                </div>
                <div class='mb-3'>
                    <label class='form-label' id='amountLabel'>Amount to Add (ETB)</label>
                    <input type='number' id='amount' class='form-control' step='0.01' min='0.01' placeholder='Enter amount' required>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Reason/Description</label>
                    <textarea id='description' class='form-control' rows='2' placeholder='Enter reason for balance update' required></textarea>
                </div>
            </form>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Update Balance',
        cancelButtonText: 'Cancel',
        didOpen: function() {
            updateWalletLabel = function() {
                const type = document.getElementById('operationType').value;
                const label = document.getElementById('amountLabel');
                label.textContent = type === 'add' ? 'Amount to Add (ETB)' : 'Amount to Subtract (ETB)';
            };
        },
        preConfirm: function() {
            const operationType = document.getElementById('operationType').value;
            const amount = document.getElementById('amount').value;
            const description = document.getElementById('description').value;
            
            if (!amount || !description) {
                Swal.showValidationMessage('Please fill in all fields');
                return false;
            }
            
            return fetch('ajax/update_wallet.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'user_id=' + userId + '&operation_type=' + operationType + '&amount=' + amount + '&description=' + encodeURIComponent(description)
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Updated!',
                    text: result.value.message + '\\nNew Balance: ETB ' + result.value.new_balance,
                    icon: 'success',
                    timer: 3000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

// ============================================================================
// TRANSACTION MANAGEMENT SWEETALERT FUNCTIONS
// ============================================================================

/**
 * Generate SweetAlert for transaction creation
 */
function getTransactionCreateScript(): string {
    return "
<script>
function createTransaction() {
    Swal.fire({
        title: 'Create Transaction',
        html: `
            <form id='transactionForm' class='text-start'>
                <div class='mb-3'>
                    <label class='form-label'>Select User</label>
                    <select id='userId' class='form-select' required>
                        <option value=''>Choose a user...</option>
                    </select>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Transaction Type</label>
                    <select id='transactionType' class='form-select' required>
                        <option value=''>Select type...</option>
                        <option value='deposit'>Deposit</option>
                        <option value='withdraw'>Withdraw</option>
                        <option value='win'>Winning</option>
                        <option value='refund'>Refund</option>
                        <option value='bonus'>Bonus</option>
                    </select>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Amount (ETB)</label>
                    <input type='number' id='amount' class='form-control' step='0.01' min='0.01' placeholder='Enter amount' required>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Description</label>
                    <textarea id='description' class='form-control' rows='2' placeholder='Enter transaction description' required></textarea>
                </div>
            </form>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Create Transaction',
        cancelButtonText: 'Cancel',
        didOpen: function() {
            // Load users
            fetch('ajax/get_users.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const select = document.getElementById('userId');
                    data.users.forEach(user => {
                        const option = document.createElement('option');
                        option.value = user.id;
                        option.textContent = user.username + ' (' + user.email + ')';
                        select.appendChild(option);
                    });
                }
            });
        },
        preConfirm: function() {
            const userId = document.getElementById('userId').value;
            const type = document.getElementById('transactionType').value;
            const amount = document.getElementById('amount').value;
            const description = document.getElementById('description').value;
            
            if (!userId || !type || !amount || !description) {
                Swal.showValidationMessage('Please fill in all fields');
                return false;
            }
            
            return fetch('ajax/create_transaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'user_id=' + userId + '&type=' + type + '&amount=' + amount + '&description=' + encodeURIComponent(description)
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Success!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

// ============================================================================
// UTILITY SWEETALERT FUNCTIONS
// ============================================================================

/**
 * Generate SweetAlert for bulk operations
 */
function getBulkOperationScript(): string {
    return "
<script>
function performBulkOperation(operation, itemType) {
    const checkboxes = document.querySelectorAll('input[name=\"selected_items[]\"]:checked');
    
    if (checkboxes.length === 0) {
        Swal.fire('No Selection', 'Please select at least one item to perform this operation', 'warning');
        return;
    }
    
    const itemIds = Array.from(checkboxes).map(cb => cb.value);
    
    let title, message, confirmText, confirmColor;
    
    switch(operation) {
        case 'delete':
            title = 'Delete Multiple Items';
            message = 'Are you sure you want to delete ' + checkboxes.length + ' ' + itemType + '(s)?<br><br><span class=\"text-danger\">This cannot be undone!</span>';
            confirmText = 'Delete All';
            confirmColor = '#ef4444';
            break;
        case 'activate':
            title = 'Activate Multiple Items';
            message = 'Are you sure you want to activate ' + checkboxes.length + ' ' + itemType + '(s)?';
            confirmText = 'Activate All';
            confirmColor = '#10b981';
            break;
        case 'deactivate':
            title = 'Deactivate Multiple Items';
            message = 'Are you sure you want to deactivate ' + checkboxes.length + ' ' + itemType + '(s)?';
            confirmText = 'Deactivate All';
            confirmColor = '#f59e0b';
            break;
    }
    
    Swal.fire({
        title: title,
        html: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: confirmColor,
        cancelButtonColor: '#6b7280',
        confirmButtonText: confirmText,
        cancelButtonText: 'Cancel',
        showLoaderOnConfirm: true,
        preConfirm: function() {
            return fetch('ajax/bulk_operation.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'operation=' + operation + '&item_type=' + itemType + '&item_ids=' + itemIds.join(',')
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Success!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

/**
 * Generate SweetAlert for export functionality
 */
function getExportScript(): string {
    return "
<script>
function exportData(dataType, filters = {}) {
    const params = new URLSearchParams();
    params.append('data_type', dataType);
    Object.keys(filters).forEach(key => {
        if (filters[key]) {
            params.append(key, filters[key]);
        }
    });
    
    Swal.fire({
        title: 'Export Data',
        html: 'Preparing your export file...<br><small>This may take a few moments.</small>',
        icon: 'info',
        showConfirmButton: false,
        allowOutsideClick: false,
        didOpen: function() {
            Swal.showLoading();
            
            fetch('ajax/export_data.php?' + params.toString())
            .then(response => {
                if (response.ok) {
                    return response.blob();
                }
                throw new Error('Export failed');
            })
            .then(blob => {
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = dataType + '_export_' + new Date().toISOString().slice(0, 10) + '.csv';
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                
                Swal.fire({
                    title: 'Export Complete!',
                    text: 'Your file has been downloaded successfully.',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                });
            })
            .catch(error => {
                Swal.fire('Export Failed', 'There was an error generating your export file.', 'error');
            });
        }
    });
}
</script>";
}

/**
 * Generate SweetAlert for system settings update
 */
function getSettingsUpdateScript(): string {
    return "
<script>
function updateSystemSettings() {
    Swal.fire({
        title: 'Update System Settings',
        html: `
            <form id='settingsForm' class='text-start'>
                <div class='mb-3'>
                    <label class='form-label'>Maintenance Mode</label>
                    <select id='maintenanceMode' class='form-select'>
                        <option value='0'>Disabled</option>
                        <option value='1'>Enabled</option>
                    </select>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Debug Mode</label>
                    <select id='debugMode' class='form-select'>
                        <option value='0'>Disabled</option>
                        <option value='1'>Enabled</option>
                    </select>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Max Games Per Day</label>
                    <input type='number' id='maxGamesPerDay' class='form-control' min='0' max='100' placeholder='0 for unlimited'>
                </div>
                <div class='mb-3'>
                    <label class='form-label'>Default Ticket Price (ETB)</label>
                    <input type='number' id='defaultTicketPrice' class='form-control' step='0.01' min='1' placeholder='10.00'>
                </div>
            </form>
        `,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Update Settings',
        cancelButtonText: 'Cancel',
        preConfirm: function() {
            const maintenanceMode = document.getElementById('maintenanceMode').value;
            const debugMode = document.getElementById('debugMode').value;
            const maxGamesPerDay = document.getElementById('maxGamesPerDay').value;
            const defaultTicketPrice = document.getElementById('defaultTicketPrice').value;
            
            return fetch('ajax/update_settings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'maintenance_mode=' + maintenanceMode + '&debug_mode=' + debugMode + '&max_games_per_day=' + maxGamesPerDay + '&default_ticket_price=' + defaultTicketPrice
            })
            .then(response => response.json())
            .catch(error => {
                Swal.showValidationMessage('Request failed: ' + error);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.success) {
                Swal.fire({
                    title: 'Settings Updated!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}
</script>";
}

/**
 * Generate SweetAlert for confirmation dialogs
 */
function getConfirmationScript(): string {
    return "
<script>
// Generic confirmation dialog
function confirmAction(title, message, callback, confirmText = 'Confirm', confirmColor = '#3b82f6') {
    Swal.fire({
        title: title,
        html: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: confirmColor,
        cancelButtonColor: '#6b7280',
        confirmButtonText: confirmText,
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            callback();
        }
    });
}

// Success notification
function showSuccess(title, message, callback = null) {
    Swal.fire({
        title: title,
        text: message,
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
    }).then(() => {
        if (callback) callback();
    });
}

// Error notification
function showError(title, message) {
    Swal.fire({
        title: title,
        text: message,
        icon: 'error',
        confirmButtonColor: '#6b7280'
    });
}

// Loading dialog
function showLoading(title, message = 'Please wait...') {
    Swal.fire({
        title: title,
        html: message,
        icon: 'info',
        showConfirmButton: false,
        allowOutsideClick: false,
        didOpen: function() {
            Swal.showLoading();
        }
    });
}

// Info dialog
function showInfo(title, message) {
    Swal.fire({
        title: title,
        html: message,
        icon: 'info',
        confirmButtonColor: '#3b82f6'
    });
}
</script>";
}
?>
