<?php

return [
    // Page title and description
    'title' => 'Alertes',
    'description' => 'Gérer et surveiller vos notifications d\'alerte',
    'recent_alerts' => 'Alertes Récentes',
    'all_alerts' => 'Toutes les Alertes',
    'unread_alerts' => 'Alertes Non Lues',
    
    // Alert actions
    'mark_as_read' => 'Marquer comme Lu',
    'mark_as_unread' => 'Marquer comme Non Lu',
    'mark_all_as_read' => 'Tout Marquer comme Lu',
    'delete_alert' => 'Supprimer l\'Alerte',
    'delete_all_read' => 'Supprimer Toutes les Lues',
    'dismiss' => 'Ignorer',
    'snooze' => 'Reporter',
    'archive' => 'Archiver',
    
    // Alert types
    'keyword_alert' => 'Alerte de Mot-clé',
    'competitor_alert' => 'Alerte de Concurrent',
    'system_alert' => 'Alerte Système',
    'security_alert' => 'Alerte de Sécurité',
    'maintenance_alert' => 'Alerte de Maintenance',
    'threshold_alert' => 'Alerte de Seuil',
    'anomaly_alert' => 'Alerte d\'Anomalie',
    
    // Alert priorities
    'high_priority' => 'Priorité Élevée',
    'medium_priority' => 'Priorité Moyenne',
    'low_priority' => 'Priorité Faible',
    'critical' => 'Critique',
    'urgent' => 'Urgent',
    'normal' => 'Normal',
    'info' => 'Info',
    
    // Alert status
    'read' => 'Lu',
    'unread' => 'Non Lu',
    'archived' => 'Archivé',
    'snoozed' => 'Reporté',
    'dismissed' => 'Ignoré',
    'active' => 'Actif',
    'resolved' => 'Résolu',
    
    // Alert filters
    'filter_by_type' => 'Filtrer par Type',
    'filter_by_priority' => 'Filtrer par Priorité',
    'filter_by_status' => 'Filtrer par Statut',
    'filter_by_date' => 'Filtrer par Date',
    'all_types' => 'Tous les Types',
    'all_priorities' => 'Toutes les Priorités',
    'all_statuses' => 'Tous les Statuts',
    
    // Alert messages
    'no_alerts' => 'Aucune alerte',
    'no_unread_alerts' => 'Aucune alerte non lue',
    'no_alerts_found' => 'Aucune alerte trouvée correspondant à vos critères',
    'alert_marked_read' => 'Alerte marquée comme lue',
    'alert_marked_unread' => 'Alerte marquée comme non lue',
    'alert_deleted' => 'Alerte supprimée avec succès',
    'alerts_deleted' => 'Alertes supprimées avec succès',
    'all_alerts_marked_read' => 'Toutes les alertes marquées comme lues',
    
    // Alert content
    'alert_title' => 'Titre de l\'Alerte',
    'alert_message' => 'Message d\'Alerte',
    'alert_details' => 'Détails de l\'Alerte',
    'triggered_by' => 'Déclenchée par',
    'triggered_at' => 'Déclenchée à',
    'related_keyword' => 'Mot-clé Associé',
    'related_competitor' => 'Concurrent Associé',
    'source_url' => 'URL Source',
    'view_source' => 'Voir la Source',
    'view_related_data' => 'Voir les Données Associées',
    
    // Alert settings
    'alert_settings' => 'Paramètres d\'Alerte',
    'notification_preferences' => 'Préférences de Notification',
    'email_notifications' => 'Notifications Email',
    'browser_notifications' => 'Notifications Navigateur',
    'mobile_notifications' => 'Notifications Mobile',
    'alert_frequency' => 'Fréquence d\'Alerte',
    'immediate' => 'Immédiat',
    'hourly' => 'Horaire',
    'daily' => 'Quotidien',
    'weekly' => 'Hebdomadaire',
    
    // Alert conditions
    'alert_conditions' => 'Conditions d\'Alerte',
    'create_condition' => 'Créer une Condition',
    'edit_condition' => 'Modifier la Condition',
    'condition_name' => 'Nom de la Condition',
    'condition_description' => 'Description de la Condition',
    'trigger_rules' => 'Règles de Déclenchement',
    'threshold_value' => 'Valeur Seuil',
    'comparison_operator' => 'Opérateur de Comparaison',
    'greater_than' => 'Supérieur à',
    'less_than' => 'Inférieur à',
    'equal_to' => 'Égal à',
    'not_equal_to' => 'Différent de',
    'contains' => 'Contient',
    'does_not_contain' => 'Ne Contient Pas',
    
    // Time-related
    'just_now' => 'À l\'instant',
    'minutes_ago' => 'Il y a :count minutes',
    'hours_ago' => 'Il y a :count heures',
    'days_ago' => 'Il y a :count jours',
    'weeks_ago' => 'Il y a :count semaines',
    'months_ago' => 'Il y a :count mois',
    
    // Pagination and loading
    'loading_alerts' => 'Chargement des alertes...',
    'load_more_alerts' => 'Charger Plus d\'Alertes',
    'showing_alerts' => 'Affichage de :count alertes',
    'total_alerts' => 'Total : :count alertes',
    
    // Export and sharing
    'export_alerts' => 'Exporter les Alertes',
    'share_alert' => 'Partager l\'Alerte',
    'print_alerts' => 'Imprimer les Alertes',
    
    // Error messages
    'error_loading_alerts' => 'Erreur lors du chargement des alertes',
    'error_marking_read' => 'Erreur lors du marquage de l\'alerte comme lue',
    'error_deleting_alert' => 'Erreur lors de la suppression de l\'alerte',
    'error_creating_condition' => 'Erreur lors de la création de la condition d\'alerte',
    'network_error' => 'Erreur réseau. Veuillez réessayer.',
    
    // Success messages
    'condition_created' => 'Condition d\'alerte créée avec succès',
    'condition_updated' => 'Condition d\'alerte mise à jour avec succès',
    'condition_deleted' => 'Condition d\'alerte supprimée avec succès',
    'settings_saved' => 'Paramètres d\'alerte sauvegardés avec succès',
    
    // Confirmation dialogs
    'delete_alert_confirmation' => 'Êtes-vous sûr de vouloir supprimer cette alerte ?',
    'delete_all_confirmation' => 'Êtes-vous sûr de vouloir supprimer toutes les alertes lues ?',
    'mark_all_read_confirmation' => 'Êtes-vous sûr de vouloir marquer toutes les alertes comme lues ?',
    
    // Empty states
    'no_alert_conditions' => 'Aucune condition d\'alerte configurée',
    'create_first_condition' => 'Créez votre première condition d\'alerte pour commencer la surveillance',
    'no_recent_alerts' => 'Aucune alerte récente à afficher',
    'check_back_later' => 'Revenez plus tard pour de nouvelles alertes',
    
    // Search and form placeholders
    'search_placeholder' => 'Rechercher des alertes...',
    'search_summary_placeholder' => 'Rechercher résumé ou prompt...',
    
    // Table headers
    'priority' => 'Priorité',
    'status' => 'Statut',
    'created' => 'Créé',
    'actions' => 'Actions',
];
