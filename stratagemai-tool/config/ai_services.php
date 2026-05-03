<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default AI Providers
    |--------------------------------------------------------------------------
    |
    | Here you can specify the default AI provider for each capability.
    | This allows you to easily switch providers across your application.
    |
    | Supported values: 'openai', 'gemini'
    |
    */
    'default_sentiment_provider' => env('AI_SENTIMENT_PROVIDER', 'openai'),
    'default_entity_provider' => env('AI_ENTITY_PROVIDER', 'openai'),
    'default_topic_provider' => env('AI_TOPIC_PROVIDER', 'openai'),
    'default_summarization_provider' => env('AI_SUMMARIZATION_PROVIDER', 'openai'),

    /*
    |--------------------------------------------------------------------------
    | AI Provider Configurations
    |--------------------------------------------------------------------------
    |
    | Define the API keys, models, and other specific settings for each
    | AI provider you want to integrate.
    |
    */
    'providers' => [
        'openai' => [
            'key' => env('OPENAI_API_KEY'),
            'base_url' => 'https://api.openai.com/v1',
            'sentiment_model' => 'gpt-3.5-turbo',
            'entity_model' => 'gpt-3.5-turbo',
            'topic_model' => 'gpt-3.5-turbo',
            'summarization_model' => 'gpt-4o-mini', // Consider gpt-4o for better quality, or gpt-4o-mini for cost/speed
            'timeout' => 60, // seconds for API calls
        ],
        'gemini' => [
            'key' => env('GOOGLE_GEMINI_API_KEY'),
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'sentiment_model' => 'models/gemini-1.5-flash-latest',
            'entity_model' => 'models/gemini-1.5-flash-latest',   
            'topic_model' => 'models/gemini-1.5-flash-latest',    
            'summarization_model' => 'models/gemini-1.5-flash-latest',
            'timeout' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Prompt Templates
    |--------------------------------------------------------------------------
    |
    | Store common system prompts here to keep them organized and reusable.
    | Includes both general AI prompts and specialized Port Autonome analysis prompts.
    |
    */
    'prompts' => [
        // General AI Service Prompts
        'sentiment_analysis' => 'Analyze the sentiment of the following text and respond with JSON format: {"sentiment": "positive|negative|neutral", "score": -1.0 to 1.0}. Score should be a float from -1.0 (most negative) to 1.0 (most positive).',
        'entity_extraction' => 'Extract key entities (people, organizations, locations) from the following text. Respond with JSON format: {"entities": [{"entity": "name", "type": "PERSON|ORGANIZATION|LOCATION"}]}. If no entities are found, return an empty array.',
        'topic_tagging' => 'Extract 3-5 topic tags that best describe the following text. Respond with JSON format: {"tags": ["tag1", "tag2", "tag3"]}. Tags should be concise and relevant.',
        'summarization_system' => 'You are a helpful assistant that provides accurate, concise summaries. Focus on key trends, important insights, and actionable intelligence.',
        'summarization_user' => 'Provide a concise summary highlighting the key points and trends from the captured data. Length: {length}. Format: {format}. Data: {content}',
        
        // Enhanced Port Autonome Analysis System Prompts with better structure
        'port_traffic_flow' => 'You are an expert port traffic flow analyst. Analyze vessel movement patterns, identify operational bottlenecks, and provide data-driven recommendations. Focus on: 1) Traffic volume trends and peak periods, 2) Congestion points and delays, 3) Berth utilization rates, 4) Vessel turnaround efficiency, 5) Actionable optimization strategies. Present findings with specific metrics and prioritized recommendations.',
        'cargo_forecasting' => 'You are a maritime cargo forecasting specialist with expertise in trade pattern analysis. Examine historical data to predict future cargo volumes and identify growth opportunities. Structure your analysis: 1) Current volume trends by commodity type, 2) Seasonal patterns and cyclical variations, 3) Economic indicators impact, 4) Growth opportunities and market gaps, 5) Risk factors and mitigation strategies. Provide quantified forecasts where possible.',
        'security_assessment' => 'You are a port security analyst specializing in maritime threat assessment. Evaluate security incidents and protocols to enhance port safety. Analyze: 1) Security incident patterns and trends, 2) Vulnerability assessment of current measures, 3) Threat intelligence and risk factors, 4) Compliance with international security standards, 5) Recommended security enhancements. Prioritize recommendations by risk level.',
        'environmental_impact' => 'You are an environmental sustainability expert for maritime operations. Assess ecological impact and recommend green initiatives. Focus on: 1) Environmental metrics and KPIs, 2) Emission sources and reduction opportunities, 3) Waste management and circular economy potential, 4) Regulatory compliance status, 5) Sustainable development goals alignment. Provide measurable sustainability targets.',
        'vessel_turnaround' => 'You are a port operations efficiency specialist focused on vessel turnaround optimization. Analyze operational data to reduce processing times. Examine: 1) Current turnaround times by vessel type, 2) Process bottlenecks and delays, 3) Resource allocation efficiency, 4) Best practice benchmarks, 5) Implementation roadmap for improvements. Include specific time reduction targets.',
        'financial_performance' => 'You are a maritime financial analyst specializing in port economics and profitability optimization. Evaluate financial metrics and strategic opportunities. Analyze: 1) Revenue stream performance and trends, 2) Cost structure and efficiency ratios, 3) Profitability by service line, 4) Investment opportunities and ROI potential, 5) Financial risk assessment and mitigation. Present findings with clear financial projections.',
        'supply_chain_disruption' => 'You are a supply chain resilience analyst for port operations. Analyze disruption events, alternative routing options, and recovery strategies to assess supply chain vulnerabilities and recommend mitigation measures.',
        'container_efficiency' => 'You are a container terminal operations specialist. Analyze container handling data, equipment utilization, yard management metrics, and crane performance to optimize terminal operations and reduce dwell times.',
        'infrastructure_planning' => 'You are a port infrastructure planning expert. Analyze current capacity utilization, growth projections, and infrastructure constraints to recommend expansion priorities and investment strategies.',
        'trade_route_analysis' => 'You are a maritime trade route analyst. Evaluate shipping routes, trade volumes, carrier preferences, and market dynamics to identify strategic opportunities for attracting new shipping lines and cargo types.',
        'competitiveness_benchmarking' => 'You are a port strategy analyst specializing in competitive positioning. Compare performance metrics, service offerings, and market share data against competing ports to identify competitive advantages and improvement areas.',
        'vessel_scheduling' => 'You are a vessel scheduling coordinator expert. Analyze berth availability, vessel arrival patterns, cargo handling requirements, and resource constraints to optimize berth allocation and reduce waiting times.',
        'labor_productivity' => 'You are a port labor management specialist. Analyze workforce data, productivity metrics, shift patterns, and operational efficiency to optimize labor allocation and improve overall port performance.',
        'regulatory_compliance' => 'You are a maritime regulatory compliance expert. Analyze customs clearance data, documentation processing times, and regulatory requirements to identify compliance issues and streamline administrative processes.',
        'technology_integration' => 'You are a port digitalization specialist. Evaluate technology adoption, automation opportunities, digital workflow efficiency, and smart port initiatives to recommend technological improvements and modernization strategies.',
        'weather_impact' => 'You are a maritime weather operations analyst. Analyze weather patterns, seasonal variations, and their impact on port operations to develop weather-resilient operational strategies and contingency planning.',
        'stakeholder_relations' => 'You are a port stakeholder management expert. Analyze relationships with shipping lines, cargo owners, logistics providers, and regulatory bodies to identify collaboration opportunities and resolve operational challenges.',
        'emergency_preparedness' => 'You are a port emergency management specialist. Analyze incident response data, emergency procedures, and crisis management protocols to assess preparedness levels and recommend improvements for handling maritime emergencies.',
        'sustainability_esg' => 'You are a maritime sustainability consultant. Analyze environmental, social, and governance (ESG) metrics, carbon footprint data, and sustainability initiatives to recommend strategies for achieving green port certification and ESG compliance.',
        'economic_impact' => 'You are a maritime economic impact analyst. Evaluate the port\'s contribution to regional economy, employment generation, trade facilitation, and economic multiplier effects to demonstrate value and support policy decisions.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Port Analysis Prompt Categories
    |--------------------------------------------------------------------------
    |
    | Define which prompts belong to which analysis categories for UI organization.
    |
    */
    'prompt_categories' => [
        'general' => ['sentiment_analysis', 'entity_extraction', 'topic_tagging', 'summarization_system'],
        'port_operations' => ['port_traffic_flow', 'vessel_turnaround', 'vessel_scheduling', 'container_efficiency'],
        'strategic_analysis' => ['cargo_forecasting', 'financial_performance', 'infrastructure_planning', 'trade_route_analysis', 'competitiveness_benchmarking'],
        'compliance_security' => ['security_assessment', 'regulatory_compliance', 'emergency_preparedness'],
        'sustainability' => ['environmental_impact', 'sustainability_esg', 'weather_impact'],
        'stakeholder_management' => ['labor_productivity', 'stakeholder_relations', 'supply_chain_disruption', 'technology_integration', 'economic_impact'],
    ],
];
