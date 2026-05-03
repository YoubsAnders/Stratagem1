<?php

return [
    // Page title and description
    'title' => 'Captured Data',
    'description' => 'Monitor and analyze captured content from various sources',
    
    // Actions
    'ai_summarize' => 'AI Summarize',
    'export' => 'Export',
    'bulk_delete' => 'Bulk Delete',
    'select_all' => 'Select All',
    'deselect_all' => 'Deselect All',
    'refresh' => 'Refresh',
    'clear_filters' => 'Clear Filters',
    'generate_ai_summary_title' => 'Generate AI Summary',
    
    // Filters
    'filter_by_keyword' => 'Filter by Keyword',
    'filter_by_competitor' => 'Filter by Competitor',
    'filter_by_source' => 'Filter by Source',
    'filter_by_service' => 'Filter by Service',
    'filter_by_sentiment' => 'Filter by Sentiment',
    'filter_by_date' => 'Filter by Date',
    'all_keywords' => 'All Keywords',
    'all_competitors' => 'All Competitors',
    'all_sources' => 'All Sources',
    'all_services' => 'All Services',
    'all_sentiments' => 'All Sentiments',
    'service' => 'Service',
    'date_range' => 'Date Range',
    
    // Table headers
    'content' => 'Content',
    'source' => 'Source',
    'keyword' => 'Keyword',
    'competitor' => 'Competitor',
    'sentiment' => 'Sentiment',
    'date_captured' => 'Date Captured',
    'actions' => 'Actions',
    'entity' => 'Entity',
    'type' => 'Type',
    'related_to' => 'Related To',
    'content_type' => 'Content Type',
    
    // Sentiment values
    'positive' => 'Positive',
    'negative' => 'Negative',
    'neutral' => 'Neutral',
    'mixed' => 'Mixed',
    
    // Content types
    'all_types' => 'All Types',
    'article' => 'Article',
    'news_article' => 'News Article',
    'blog_post' => 'Blog Post',
    'social_media' => 'Social Media',
    'press_release' => 'Press Release',
    'forum_post' => 'Forum Post',
    'website_page' => 'Website Page',
    'news' => 'News',
    'blog' => 'Blog',
    'forum' => 'Forum',
    'review' => 'Review',
    'video' => 'Video',
    'podcast' => 'Podcast',
    'other' => 'Other',
    
    // Pagination
    'showing' => 'Showing',
    'to' => 'to',
    'of' => 'of',
    'results' => 'results',
    'per_page' => 'per page',
    'no_results' => 'No results found',
    
    // Export options
    'export_selected' => 'Export Selected',
    'export_all' => 'Export All',
    'export_filtered' => 'Export Filtered',
    'export_as_pdf' => 'Export as PDF',
    'export_as_excel' => 'Export as Excel',
    'export_as_csv' => 'Export as CSV',
    'export_progress' => 'Export in progress...',
    'export_ready' => 'Export ready for download',
    'download_export' => 'Download Export',
    
    // Bulk actions
    'bulk_actions' => 'Bulk Actions',
    'selected_items' => 'Selected Items',
    'delete_selected' => 'Delete Selected',
    'mark_as_read' => 'Mark as Read',
    'mark_as_unread' => 'Mark as Unread',
    'add_to_report' => 'Add to Report',
    'share_selected' => 'Share Selected',
    
    // Confirmation messages
    'delete_confirmation' => 'Are you sure you want to delete the selected items? This action cannot be undone.',
    'bulk_delete_confirmation' => 'Are you sure you want to delete :count selected items?',
    'delete_success' => 'Items deleted successfully',
    'delete_error' => 'Error deleting items',
    
    // Loading states
    'loading' => 'Loading captured data...',
    'no_data' => 'No captured data found',
    'loading_more' => 'Loading more...',
    'refreshing' => 'Refreshing data...',
    
    // Search and filters
    'search' => 'Search',
    'search_placeholder' => 'Search captured data...',
    'search_results' => 'Search Results',
    'filter_results' => 'Filter Results',
    'clear_search' => 'Clear Search',
    'advanced_search' => 'Advanced Search',
    'quick_filters' => 'Quick Filters',
    
    // Stats
    'total_captured' => 'Total Captured',
    'filtered_results' => 'Filtered Results',
    'selected_count' => 'Selected',
    'today_count' => 'Captured Today',
    'week_count' => 'This Week',
    'month_count' => 'This Month',
    'total_entries' => 'Total Entries',
    
    // View modes
    'list_view' => 'List View',
    'card_view' => 'Card View',
    'compact_view' => 'Compact View',
    'detailed_view' => 'Detailed View',
    
    // Sorting
    'sort_by' => 'Sort by',
    'sort_date_asc' => 'Date (Oldest)',
    'sort_date_desc' => 'Date (Newest)',
    'sort_relevance' => 'Relevance',
    'sort_sentiment' => 'Sentiment',
    'sort_source' => 'Source',
    
    // Individual item actions
    'view_details' => 'View Details',
    'view_full_content' => 'View Full Content',
    'open_source' => 'Open Source',
    'copy_link' => 'Copy Link',
    'share_item' => 'Share Item',
    'add_to_favorites' => 'Add to Favorites',
    'remove_from_favorites' => 'Remove from Favorites',
    'flag_item' => 'Flag Item',
    'unflag_item' => 'Unflag Item',
    
    // Error messages
    'error_loading' => 'Error loading captured data',
    'error_deleting' => 'Error deleting item',
    'error_exporting' => 'Error exporting data',
    'error_filtering' => 'Error applying filters',
    'network_error' => 'Network error. Please check your connection.',
    'permission_error' => 'You do not have permission to perform this action',
    
    // Success messages
    'export_queued' => 'Export has been queued. You will be notified when ready.',
    'filters_applied' => 'Filters applied successfully',
    'item_deleted' => 'Item deleted successfully',
    'items_deleted' => 'Items deleted successfully',
    'data_refreshed' => 'Data refreshed successfully',
    
    // Summarizer
    'ai_content_summarizer' => 'AI Content Summarizer',
    'generate_intelligent_summaries' => 'Generate intelligent summaries of your captured data',
    'entity_type' => 'Entity Type',
    'select_keywords' => 'Select Keywords',
    'select_competitors' => 'Select Competitors',
    'choose_keywords' => 'Choose keywords...',
    'choose_competitors' => 'Choose competitors...',
    'search_keywords' => 'Search keywords...',
    'search_competitors' => 'Search competitors...',
    'date_range_type' => 'Date Range Type',
    'from_label' => 'From',
    'to_label' => 'To',
    'last_7_days' => 'Last 7 Days',
    'last_30_days' => 'Last 30 Days',
    'last_90_days' => 'Last 90 Days',
    'last_365_days' => 'Last 365 Days',
    'last_3_months' => 'Last 3 Months',
    'custom_range' => 'Custom Range',
    'today' => 'Today',
    'all_time' => 'All Time',
    'from_date' => 'From Date',
    'to_date' => 'To Date',
    'summary_length' => 'Summary Length',
    'summary_format' => 'Summary Format',
    'generate_summary' => 'Generate Summary',
    'generating' => 'Generating...',
    'generated_summary' => 'Generated Summary',
    'words' => 'words',
    'tokens' => 'tokens',
    'captured_data_details' => 'Captured Data Details',
    'view_detailed_information' => 'View detailed information about captured content',
    'processing_status' => 'Processing Status',
    'source_location' => 'Source Location',
    'publisher_location' => 'Publisher Location',
    'content_location' => 'Content Location',
];
