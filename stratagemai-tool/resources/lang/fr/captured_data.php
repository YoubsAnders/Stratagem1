<?php

return [
    // Page title and description
    'title' => 'Données Capturées',
    'description' => 'Surveiller et analyser le contenu capturé de diverses sources',
    
    // Actions
    'ai_summarize' => 'Résumé IA',
    'export' => 'Exporter',
    'bulk_delete' => 'Suppression en Masse',
    'select_all' => 'Tout Sélectionner',
    'deselect_all' => 'Tout Désélectionner',
    'refresh' => 'Actualiser',
    'clear_filters' => 'Effacer les Filtres',
    'generate_ai_summary_title' => 'Générer un Résumé IA',
    
    // Filters
    'filter_by_keyword' => 'Filtrer par Mot-clé',
    'filter_by_competitor' => 'Filtrer par Concurrent',
    'filter_by_source' => 'Filtrer par Source',
    'filter_by_service' => 'Filtrer par Service',
    'filter_by_sentiment' => 'Filtrer par Sentiment',
    'filter_by_date' => 'Filtrer par Date',
    'all_keywords' => 'Tous les Mots-clés',
    'all_competitors' => 'Tous les Concurrents',
    'all_sources' => 'Toutes les Sources',
    'all_services' => 'Tous les Services',
    'all_sentiments' => 'Tous les Sentiments',
    'service' => 'Service',
    'date_range' => 'Plage de Dates',
    
    // Table headers
    'content' => 'Contenu',
    'source' => 'Source',
    'keyword' => 'Mot-clé',
    'competitor' => 'Concurrent',
    'sentiment' => 'Sentiment',
    'date_captured' => 'Date de Capture',
    'actions' => 'Actions',
    'entity' => 'Entité',
    'type' => 'Type',
    'related_to' => 'Lié à',
    'content_type' => 'Type de Contenu',
    
    // Sentiment values
    'positive' => 'Positif',
    'negative' => 'Négatif',
    'neutral' => 'Neutre',
    'mixed' => 'Mixte',
    
    // Content types
    'all_types' => 'Tous les Types',
    'article' => 'Article',
    'news_article' => 'Article de Presse',
    'blog_post' => 'Article de Blog',
    'social_media' => 'Média Social',
    'press_release' => 'Communiqué de Presse',
    'forum_post' => 'Message de Forum',
    'website_page' => 'Page Web',
    'news' => 'Actualités',
    'blog' => 'Blog',
    'forum' => 'Forum',
    'review' => 'Avis',
    'video' => 'Vidéo',
    'podcast' => 'Podcast',
    'other' => 'Autre',
    
    // Pagination
    'showing' => 'Affichage de',
    'to' => 'à',
    'of' => 'sur',
    'results' => 'résultats',
    'per_page' => 'par page',
    'no_results' => 'Aucun résultat trouvé',
    
    // Export options
    'export_selected' => 'Exporter la Sélection',
    'export_all' => 'Tout Exporter',
    'export_filtered' => 'Exporter les Filtrés',
    'export_as_pdf' => 'Exporter en PDF',
    'export_as_excel' => 'Exporter en Excel',
    'export_as_csv' => 'Exporter en CSV',
    'export_progress' => 'Export en cours...',
    'export_ready' => 'Export prêt pour téléchargement',
    'download_export' => 'Télécharger l\'Export',
    
    // Bulk actions
    'bulk_actions' => 'Actions en Masse',
    'selected_items' => 'Éléments Sélectionnés',
    'delete_selected' => 'Supprimer la Sélection',
    'mark_as_read' => 'Marquer comme Lu',
    'mark_as_unread' => 'Marquer comme Non Lu',
    'add_to_report' => 'Ajouter au Rapport',
    'share_selected' => 'Partager la Sélection',
    
    // Confirmation messages
    'delete_confirmation' => 'Êtes-vous sûr de vouloir supprimer les éléments sélectionnés ? Cette action ne peut pas être annulée.',
    'bulk_delete_confirmation' => 'Êtes-vous sûr de vouloir supprimer :count éléments sélectionnés ?',
    'delete_success' => 'Éléments supprimés avec succès',
    'delete_error' => 'Erreur lors de la suppression des éléments',
    
    // Loading states
    'loading' => 'Chargement des données capturées...',
    'no_data' => 'Aucune donnée capturée trouvée',
    'loading_more' => 'Chargement en cours...',
    'refreshing' => 'Actualisation des données...',
    
    // Search and filters
    'search' => 'Recherche',
    'search_placeholder' => 'Rechercher dans les données...',
    
    // Stats
    'total_entries' => 'Total des Entrées',
    
    // Summarizer
    'ai_content_summarizer' => 'Résumeur de Contenu IA',
    'generate_intelligent_summaries' => 'Générer des résumés intelligents de vos données capturées',
    'entity_type' => 'Type d\'Entité',
    'select_keywords' => 'Sélectionner les Mots-clés',
    'select_competitors' => 'Sélectionner les Concurrents',
    'choose_keywords' => 'Choisir les mots-clés...',
    'choose_competitors' => 'Choisir les concurrents...',
    'search_keywords' => 'Rechercher des mots-clés...',
    'search_competitors' => 'Rechercher des concurrents...',
    'date_range_type' => 'Type de Plage de Dates',
    'from_label' => 'De',
    'to_label' => 'À',
    'last_7_days' => 'Les 7 Derniers Jours',
    'last_30_days' => 'Les 30 Derniers Jours',
    'last_90_days' => 'Les 90 Derniers Jours',
    'last_365_days' => 'Les 365 Derniers Jours',
    'last_3_months' => 'Les 3 Derniers Mois',
    'custom_range' => 'Plage Personnalisée',
    'today' => 'Aujourd\'hui',
    'all_time' => 'Tout le Temps',
    'from_date' => 'Date de Début',
    'to_date' => 'Date de Fin',
    'summary_length' => 'Longueur du Résumé',
    'summary_format' => 'Format du Résumé',
    'generate_summary' => 'Générer un Résumé',
    'generating' => 'Génération en cours...',
    'generated_summary' => 'Résumé Généré',
    'words' => 'mots',
    'tokens' => 'jetons',
    'captured_data_details' => 'Détails des Données Capturées',
    'view_detailed_information' => 'Voir les informations détaillées sur le contenu capturé',
    'processing_status' => 'Statut de Traitement',
];
