<?php 
require 'db.php';

/* ================= STATISTICS ================= */
$stats = [];

// Total records
$totalStmt = $conn->prepare("SELECT COUNT(*) FROM vendors");
$totalStmt->execute();
$totalStmt->bind_result($stats['total_records']);
$totalStmt->fetch();
$totalStmt->close();

// Today registered
$todayStmt = $conn->prepare("SELECT COUNT(*) FROM vendors WHERE DATE(created_at) = CURDATE()");
$todayStmt->execute();
$todayStmt->bind_result($stats['today_registered']);
$todayStmt->fetch();
$todayStmt->close();

// Yesterday registered
$yesterdayStmt = $conn->prepare("SELECT COUNT(*) FROM vendors WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
$yesterdayStmt->execute();
$yesterdayStmt->bind_result($stats['yesterday_registered']);
$yesterdayStmt->fetch();
$yesterdayStmt->close();

// This week registered
$weekStmt = $conn->prepare("SELECT COUNT(*) FROM vendors WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
$weekStmt->execute();
$weekStmt->bind_result($stats['week_registered']);
$weekStmt->fetch();
$weekStmt->close();

// This month registered
$monthStmt = $conn->prepare("SELECT COUNT(*) FROM vendors WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
$monthStmt->execute();
$monthStmt->bind_result($stats['month_registered']);
$monthStmt->fetch();
$monthStmt->close();

// Company type statistics
$typeStatsStmt = $conn->prepare("SELECT company_type, COUNT(*) as count FROM vendors GROUP BY company_type");
$typeStatsStmt->execute();
$typeStatsResult = $typeStatsStmt->get_result();
$companyTypeStats = [];
while ($row = $typeStatsResult->fetch_assoc()) {
    $companyTypeStats[$row['company_type']] = $row['count'];
}
$typeStatsStmt->close();

/* ================= FILTERS ================= */
$companyTypeFilter = $_GET['company_type'] ?? '';
$search = trim($_GET['search'] ?? '');

// Get unique company types for filter dropdown
$typesStmt = $conn->prepare("SELECT DISTINCT company_type FROM vendors WHERE company_type IS NOT NULL AND company_type != '' ORDER BY company_type");
$typesStmt->execute();
$typesResult = $typesStmt->get_result();
$companyTypes = [];
while ($row = $typesResult->fetch_assoc()) {
    $companyTypes[] = $row['company_type'];
}
$typesStmt->close();

/* ================= PAGINATION ================= */
$limit = 12;
$page  = (isset($_GET['page']) && is_numeric($_GET['page'])) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

/* ================= COUNT & DATA ================= */
$whereConditions = [];
$params = [];
$types = "";

if ($search != '') {
    $whereConditions[] = "(vendor_name LIKE ? OR mobile LIKE ? OR pan_no LIKE ?)";
    $searchLike = "%$search%";
    array_push($params, $searchLike, $searchLike, $searchLike);
    $types .= "sss";
}

if ($companyTypeFilter != '') {
    $whereConditions[] = "company_type = ?";
    $params[] = $companyTypeFilter;
    $types .= "s";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Count query
$countSql = "SELECT COUNT(*) FROM vendors $whereClause";
$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();

$totalPages = ceil($totalRows / $limit);

// Data query
$sql = "SELECT * FROM vendors $whereClause ORDER BY id DESC LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$params[] = $start;
$params[] = $limit;
$types .= "ii";

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Directory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #f8fafc;
            --dark: #0f172a;
            --darker: #020617;
            --light-dark: #1e293b;
            --text: #e2e8f0;
            --text-muted: #e2e8f0;
            --success: #10b981;
            --info: #3b82f6;
            --warning: #f59e0b;
            --danger: #ef4444;
            --border: #334155;
        }
        
        body {
            background: linear-gradient(135deg, var(--darker) 0%, var(--dark) 100%);
            color: var(--text);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }
        
        .stat-card {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.2);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary) 0%, var(--info) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .company-type-badge {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .vendor-card {
            background: rgba(15, 23, 42, 0.9);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .vendor-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary);
            box-shadow: 0 15px 35px rgba(99, 102, 241, 0.25);
        }
        
        .vendor-image {
            height: 200px;
            width: 100%;
            object-fit: cover;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .vendor-image:hover {
            transform: scale(1.05);
        }
        
        .modal-content {
            background: var(--dark);
            border: 1px solid var(--border);
            border-radius: 20px;
        }
        
        .modal-header {
            border-bottom: 1px solid var(--border);
        }
        
        .modal-body img {
            max-width: 100%;
            border-radius: 12px;
        }
        
        .form-control, .form-select {
            background: var(--light-dark);
            border: 1px solid var(--border);
            color: var(--text);
            border-radius: 12px;
            padding: 0.75rem 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            background: var(--light-dark);
            border-color: var(--primary);
            color: var(--text);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        }
        
        .btn-outline-secondary {
            border-color: var(--border);
            color: var(--text-muted);
            border-radius: 12px;
        }
        
        .btn-outline-secondary:hover {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }
        
        .pagination .page-link {
            background: var(--dark);
            border: 1px solid var(--border);
            color: var(--text);
            margin: 0 4px;
            border-radius: 12px !important;
            min-width: 45px;
            text-align: center;
        }
        
        .pagination .page-link:hover {
            background: var(--light-dark);
            border-color: var(--primary);
        }
        
        .pagination .active .page-link {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-color: var(--primary);
        }
        
        .company-type-stats {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .company-type-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border);
        }
        
        .company-type-item:last-child {
            border-bottom: none;
        }
        
        .filter-badge {
            background: var(--light-dark);
            color: var(--text);
            border: 1px solid var(--border);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0.25rem;
        }
        
        .filter-badge.active {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-color: var(--primary);
        }
        
        .close-filter {
            cursor: pointer;
            opacity: 0.7;
        }
        
        .close-filter:hover {
            opacity: 1;
        }

        .form-control::placeholder {
    color: #fff;
    opacity: 1;
}

    </style>
</head>
<body>
    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Image Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" alt="" class="img-fluid">
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4 px-4 px-lg-5">
        <!-- Header -->
        <div class="mb-5">
            <h1 class="display-6 fw-bold mb-3">
                <i class="bi bi-building me-2"></i>Vendor Directory
            </h1>
           
        </div>
        
        <!-- Quick Stats -->
        <div class="row g-4 mb-5">
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['total_records']) ?></div>
                    <div class="stat-label">Total Records</div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['today_registered']) ?></div>
                    <div class="stat-label">Today Registered</div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['yesterday_registered']) ?></div>
                    <div class="stat-label">Yesterday Registered</div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['week_registered']) ?></div>
                    <div class="stat-label">This Week</div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['month_registered']) ?></div>
                    <div class="stat-label">This Month</div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
                <div class="stat-card">
                    <div class="stat-number"><?= count($companyTypes) ?></div>
                    <div class="stat-label">Company Types</div>
                </div>
            </div>
        </div>
        
        <!-- Company Type Stats -->
        <?php if (!empty($companyTypeStats)): ?>
        <div class="company-type-stats mb-5">
            <h5 class="mb-4"><i class="bi bi-pie-chart me-2"></i>Company Type Distribution</h5>
            <div class="row">
                <?php foreach ($companyTypeStats as $type => $count): 
                    $percentage = $stats['total_records'] > 0 ? ($count / $stats['total_records']) * 100 : 0;
                ?>
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="company-type-item">
                        <span class="d-flex align-items-center">
                            <span class="company-type-badge me-3"><?= htmlspecialchars($type) ?></span>
                            <span class="text"><?= number_format($count) ?> records</span>
                        </span>
                        <span class="text-primary fw-bold"><?= number_format($percentage, 1) ?>%</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Search and Filter Section -->
        <div class="card border-0 bg-transparent mb-4">
            <div class="card-body p-4">
                <form method="get" id="filterForm" class="row g-3">
                 
<div class="col-md-6">
    <div class="input-group">
        <input
            type="text"
            name="search"
            class="form-control bg-dark text-white border-secondary"
            placeholder="Enter name or mobile number"
            value="<?= htmlspecialchars($search ?? '') ?>"
        >
    </div>
</div>

                    <div class="col-md-4">
                        <select name="company_type" class="form-select" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Choose Company Type</option>
                            <?php foreach ($companyTypes as $type): ?>
                            <option value="<?= htmlspecialchars($type) ?>" 
                                <?= $companyTypeFilter == $type ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-2"></i>Apply Filters
                        </button>
                    </div>
                </form>
                
                <!-- Active Filters -->
                <?php if ($search || $companyTypeFilter): ?>
                <div class="mt-4">
                    <small style="color:white;" class="text mb-2 d-block">Active Filters:</small>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($search): ?>
                        <span class="filter-badge">
                            Search: "<?= htmlspecialchars($search) ?>"
                            <a href="?company_type=<?= urlencode($companyTypeFilter) ?>" 
                               class="close-filter text-white">
                                <i class="bi bi-x"></i>
                            </a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if ($companyTypeFilter): ?>
                        <span class="filter-badge active">
                            Type: <?= htmlspecialchars($companyTypeFilter) ?>
                            <a href="?search=<?= urlencode($search) ?>" 
                               class="close-filter text-white">
                                <i class="bi bi-x"></i>
                            </a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if ($search || $companyTypeFilter): ?>
                        <a href="?" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Clear All
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Results Count -->
        <div class="mb-4">
            <p class="text">
                Showing <?= $result->num_rows ?> of <?= number_format($totalRows) ?> records
                <?php if ($search): ?>
                for "<strong><?= htmlspecialchars($search) ?></strong>"
                <?php endif; ?>
                <?php if ($companyTypeFilter): ?>
                in <span class="company-type-badge"><?= htmlspecialchars($companyTypeFilter) ?></span>
                <?php endif; ?>
            </p>
        </div>
        
        <!-- Vendors Grid -->
        <?php if ($result->num_rows == 0): ?>
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="bi bi-search" style="font-size: 4rem; color: var(--text-muted);"></i>
            </div>
            <h4 class="mb-3">No vendors found</h4>
            <p class="text mb-4">Try adjusting your search or filter criteria</p>
            <a href="?" class="btn btn-primary">
                <i class="bi bi-arrow-clockwise me-2"></i>Reset Filters
            </a>
        </div>
        <?php endif; ?>
        
        <div class="row g-4">
            <?php while ($row = $result->fetch_assoc()): 
                $vendorImage = !empty($row['vendor_image']) ? $row['vendor_image'] : 'https://via.placeholder.com/400x200/1e293b/94a3b8?text=No+Image';
                $panImage = !empty($row['pan_image']) ? $row['pan_image'] : 'https://via.placeholder.com/400x250/1e293b/94a3b8?text=No+PAN+Image';
            ?>
            <div class="col-xxl-3 col-xl-4 col-lg-4 col-md-6">
                <div class="vendor-card p-4">
                    <!-- Images Section -->
                    <div class="row g-2 mb-4">
                        <div class="col-6">
                            <img src="<?= htmlspecialchars($vendorImage) ?>" 
                                 alt="Vendor Image" 
                                 class="vendor-image rounded-3"
                                 onclick="openImageModal('<?= htmlspecialchars($vendorImage) ?>')"
                                 data-bs-toggle="tooltip" 
                                 title="Click to view full image">
                            <small class="d-block text-center text mt-1">Trade License Image</small>
                        </div>
                        <div class="col-6">
                            <img src="<?= htmlspecialchars($panImage) ?>" 
                                 alt="PAN Image" 
                                 class="vendor-image rounded-3"
                                 onclick="openImageModal('<?= htmlspecialchars($panImage) ?>')"
                                 data-bs-toggle="tooltip" 
                                 title="Click to view full image">
                            <small class="d-block text-center text mt-1">PAN Image</small>
                        </div>
                    </div>
                    
                    <!-- Vendor Info -->
                    <h5 class="mb-2"><?= htmlspecialchars($row['vendor_name']) ?></h5>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="company-type-badge"><?= htmlspecialchars($row['company_type']) ?></span>
                        <?php if ($row['created_at']): ?>
                        <small class="text">
                            <?= date('M d, Y', strtotime($row['created_at'])) ?>
                        </small>
                        <?php endif; ?>
                    </div>
                    
                    <p class="mb-3 small text">
                        <i class="bi bi-geo-alt me-1"></i>
                        <?= htmlspecialchars(mb_strimwidth($row['address'], 0, 60, '...')) ?>
                    </p>
                    
                    <div class="small">
                        <div class="mb-2">
                            <i class="bi bi-telephone me-2"></i>
                            <strong>Mobile:</strong> <?= htmlspecialchars($row['mobile']) ?>
                        </div>
                        <div class="mb-2">
                            <i class="bi bi-envelope me-2"></i>
                            <strong>Email:</strong> 
                            <a href="mailto:<?= htmlspecialchars($row['email']) ?>" class="text-info">
                                <?= htmlspecialchars($row['email']) ?>
                            </a>
                        </div>
                        <div class="mb-2">
                            <i class="bi bi-credit-card me-2"></i>
                            <strong>PAN:</strong> <?= htmlspecialchars($row['pan_no']) ?>
                        </div>
                        <?php if (!empty($row['trade_license_no'])): ?>
                        <div class="mb-2">
                            <i class="bi bi-file-text me-2"></i>
                            <strong>Trade License:</strong> <?= htmlspecialchars($row['trade_license_no']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav class="mt-5">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" 
                       href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&company_type=<?= urlencode($companyTypeFilter) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= ($i == $page ? 'active' : '') ?>">
                    <a class="page-link"
                       href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&company_type=<?= urlencode($companyTypeFilter) ?>">
                        <?= $i ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" 
                       href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&company_type=<?= urlencode($companyTypeFilter) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image modal functionality
        function openImageModal(imageSrc) {
            document.getElementById('modalImage').src = imageSrc;
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
        
        // Auto-submit search on typing after delay
        let searchTimeout;
        document.querySelector('input[name="search"]').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 500);
        });
    </script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>