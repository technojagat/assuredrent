<div class="table-responsive">
    <table class="table table-sm table-bordered quarter-stats-table">
        <thead class="table-light">
            <tr>
                <th>Metric</th>
                <th>Value</th>
                <th>Metric</th>
                <th>Value</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Number of Deposits</strong></td>
                <td>{{ $stats['number_of_deposit'] ?? 0 }}</td>
                <td><strong>Number of Withdrawals</strong></td>
                <td>{{ $stats['number_of_withdrawal'] ?? 0 }}</td>
            </tr>
            <tr>
                <td><strong>Amount of Deposits</strong></td>
                <td><strong>${{ number_format((float)($stats['amount_of_deposit'] ?? 0), 2) }}</strong></td>
                <td><strong>Amount of Withdrawals</strong></td>
                <td><strong>${{ number_format((float)($stats['amount_of_withdrawal'] ?? 0), 2) }}</strong></td>
            </tr>
            <tr>
                <td><strong>Average Deposit</strong></td>
                <td>${{ number_format((float)($stats['average_amount_of_deposit'] ?? 0), 2) }}</td>
                <td><strong>Average Withdrawal</strong></td>
                <td>${{ number_format((float)($stats['average_amount_of_withdrawal'] ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td><strong>Highest Deposit</strong></td>
                <td class="text-success">${{ number_format((float)($stats['highest_deposit'] ?? 0), 2) }}</td>
                <td><strong>Highest Withdrawal</strong></td>
                <td class="text-danger">${{ number_format((float)($stats['highest_withdrawal'] ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td><strong>Lowest Deposit</strong></td>
                <td>${{ number_format((float)($stats['lowest_deposit'] ?? 0), 2) }}</td>
                <td><strong>Lowest Withdrawal</strong></td>
                <td>${{ number_format((float)($stats['lowest_withdrawal'] ?? 0), 2) }}</td>
            </tr>
            <tr class="table-info">
                <td><strong>Highest Balance</strong></td>
                <td><strong>${{ number_format((float)($stats['highest_balance'] ?? 0), 2) }}</strong></td>
                <td><strong>Lowest Balance</strong></td>
                <td><strong>${{ number_format((float)($stats['lowest_balance'] ?? 0), 2) }}</strong></td>
            </tr>
            <tr>
                <td><strong>Average Balance</strong></td>
                <td>${{ number_format((float)($stats['average_balance'] ?? 0), 2) }}</td>
                <td><strong>Number of NSF</strong></td>
                <td>{{ $stats['number_of_nsf'] ?? 0 }}</td>
            </tr>
            <tr>
                <td><strong>Number of Overdrafts</strong></td>
                <td>{{ $stats['number_of_overdraft'] ?? 0 }}</td>
                <td><strong>Average Overdraft</strong></td>
                <td>${{ number_format((float)($stats['average_amount_overdraft'] ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td><strong>Newest Transaction</strong></td>
                <td>{{ $stats['newest_transaction'] ?? 'N/A' }}</td>
                <td><strong>Oldest Transaction</strong></td>
                <td>{{ $stats['oldest_transaction'] ?? 'N/A' }}</td>
            </tr>
        </tbody>
    </table>
</div>