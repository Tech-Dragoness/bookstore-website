<?php
// Build query string for pagination
$query_params = $_GET;
unset($query_params['page']);
$query_string = http_build_query($query_params);
$query_string = !empty($query_string) ? '&' . $query_string : '';
?>

<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?><?php echo $query_string; ?>">Previous</a>
    <?php else: ?>
        <span class="disabled">Previous</span>
    <?php endif; ?>
    
    <?php
    $start_page = max(1, $page - 2);
    $end_page = min($total_pages, $page + 2);
    
    if ($start_page > 1) {
        echo '<a href="?page=1' . $query_string . '">1</a>';
        if ($start_page > 2) {
            echo '<span class="disabled">...</span>';
        }
    }
    
    for ($i = $start_page; $i <= $end_page; $i++):
        if ($i == $page): ?>
            <span class="active"><?php echo $i; ?></span>
        <?php else: ?>
            <a href="?page=<?php echo $i; ?><?php echo $query_string; ?>"><?php echo $i; ?></a>
        <?php endif;
    endfor;
    
    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) {
            echo '<span class="disabled">...</span>';
        }
        echo '<a href="?page=' . $total_pages . $query_string . '">' . $total_pages . '</a>';
    }
    ?>
    
    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?><?php echo $query_string; ?>">Next</a>
    <?php else: ?>
        <span class="disabled">Next</span>
    <?php endif; ?>
</div>