#!/usr/bin/env python3
"""
AI Energy Chat Assistant - Using Google Gemini API
Provides natural language summaries of energy consumption and answers user questions
"""

import json
import sys
import requests
import re
from datetime import datetime

# Configuration
GEMINI_API_KEY = 'AIzaSyDxvFRiGX6jhR4b1UHpmCJy8IluzMrZlmg'
GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent'

def analyze_energy_data(consumption_data, user_question):
    """
    Analyze energy consumption data using Gemini API
    
    Args:
        consumption_data: Dict with energy metrics
        user_question: User's question about their energy
    
    Returns:
        Dict with AI response and analysis
    """
    
    # Build prompt for Gemini
    prompt = build_energy_prompt(consumption_data, user_question)
    
    # Call Gemini API
    response = call_gemini_api(prompt)
    
    if 'error' in response:
        return response
    
    # Parse and enhance response
    analysis = {
        'response': response.get('text', ''),
        'data_summary': extract_data_summary(consumption_data),
        'recommendations': extract_recommendations(response.get('text', '')),
        'timestamp': datetime.now().isoformat(),
        'insight_level': determine_insight_level(consumption_data)
    }
    
    return analysis


def build_energy_prompt(consumption_data, user_question):
    """Build a detailed prompt for Gemini with energy data context"""
    
    prompt = f"""You are an expert Smart Meter Energy Assistant. You help users understand their electricity consumption patterns and provide practical insights.

Current Energy Data Summary:
- Daily Average Usage: {consumption_data.get('daily_average', 'N/A')} kWh
- Peak Hour Usage: {consumption_data.get('peak_hour_usage', 'N/A')} kWh
- Monthly Estimate: {consumption_data.get('monthly_estimate', 'N/A')} kWh
- Monthly Cost Estimate: ₹{consumption_data.get('monthly_cost_estimate', 'N/A')}
- Highest Consumption Day: {consumption_data.get('highest_consumption_day', 'N/A')}
- Top Energy Consumer: {consumption_data.get('highest_device', 'N/A')}
- Trend: {consumption_data.get('trend', 'N/A')} (stable/increasing/decreasing)
- Comparison to Last Month: {consumption_data.get('comparison', 'N/A')}%
- Peak Hours (Tariff Rate): {consumption_data.get('peak_hours', '18:00-22:00')}
- Off-Peak Hours (Tariff Rate): {consumption_data.get('offpeak_hours', '22:00-6:00')}

User's Question: "{user_question}"

Provide a friendly, conversational response that:
1. Directly answers their question
2. References actual data from their consumption patterns
3. Provides context (comparisons, trends)
4. Suggests practical ways to reduce consumption if relevant
5. Explains any unusual patterns or anomalies
6. Uses simple language (avoid technical jargon)

Format your response as a helpful chat message (2-3 paragraphs). Be encouraging and practical."""
    
    return prompt


def call_gemini_api(prompt):
    """Call Google Gemini API and get response"""
    
    url = f"{GEMINI_API_URL}?key={GEMINI_API_KEY}"
    
    payload = {
        'contents': [
            {
                'parts': [
                    {
                        'text': prompt
                    }
                ]
            }
        ]
    }
    
    headers = {
        'Content-Type': 'application/json'
    }
    
    try:
        response = requests.post(url, json=payload, headers=headers, timeout=30)
        response.raise_for_status()
        
        result = response.json()
        
        if 'candidates' in result and len(result['candidates']) > 0:
            text_content = result['candidates'][0]['content']['parts'][0]['text']
            return {'text': text_content, 'success': True}
        else:
            return {'error': 'Invalid response from Gemini API', 'success': False}
    
    except requests.exceptions.RequestException as e:
        return {'error': f'API request failed: {str(e)}', 'success': False}
    except json.JSONDecodeError as e:
        return {'error': f'Failed to parse API response: {str(e)}', 'success': False}


def extract_data_summary(consumption_data):
    """Extract key data points from consumption data"""
    
    return {
        'daily_average': consumption_data.get('daily_average', 0),
        'peak_usage': consumption_data.get('peak_hour_usage', 0),
        'monthly_estimate': consumption_data.get('monthly_estimate', 0),
        'monthly_cost': consumption_data.get('monthly_cost_estimate', 0),
        'trend': consumption_data.get('trend', 'stable'),
        'top_device': consumption_data.get('highest_device', 'Unknown')
    }


def extract_recommendations(ai_response):
    """Extract actionable recommendations from AI response"""
    
    recommendations = []
    
    # Simple keyword matching for common suggestions
    if any(word in ai_response.lower() for word in ['reduce', 'turn off', 'disconnect', 'avoid']):
        recommendations.append('Consider reducing non-essential device usage')
    
    if any(word in ai_response.lower() for word in ['peak', 'evening', 'night']):
        recommendations.append('Schedule heavy loads during off-peak hours')
    
    if any(word in ai_response.lower() for word in ['ac', 'cooling', 'heating']):
        recommendations.append('Optimize HVAC settings for efficiency')
    
    if any(word in ai_response.lower() for word in ['steady', 'consistent', 'stable']):
        recommendations.append('Your usage pattern is stable - maintain current practices')
    
    if any(word in ai_response.lower() for word in ['increase', 'spike', 'higher']):
        recommendations.append('Investigate recent changes in device usage patterns')
    
    return recommendations[:3]  # Return top 3 recommendations


def determine_insight_level(consumption_data):
    """Determine insight level based on data patterns"""
    
    daily_avg = float(consumption_data.get('daily_average', 0))
    trend = consumption_data.get('trend', 'stable').lower()
    
    if daily_avg > 25:
        level = 'high'
    elif daily_avg > 15:
        level = 'moderate'
    else:
        level = 'low'
    
    if 'increas' in trend:
        level = f"{level}_increasing"
    elif 'decreas' in trend:
        level = f"{level}_decreasing"
    
    return level


def generate_chart_data(consumption_data):
    """Generate chart-ready data from consumption info"""
    
    return {
        'labels': ['Peak Hours', 'Off-Peak', 'Average Daily'],
        'values': [
            consumption_data.get('peak_hour_usage', 0),
            consumption_data.get('daily_average', 0) * 0.6,  # Estimate
            consumption_data.get('daily_average', 0)
        ],
        'colors': ['#ff6b6b', '#4ecdc4', '#45b7d1']
    }


def main():
    """Main entry point for command-line usage"""
    
    if len(sys.argv) < 3:
        print(json.dumps({
            'error': 'Usage: python ai_energy_chat.py <consumption_data_json> <question>'
        }))
        sys.exit(1)
    
    try:
        consumption_data = json.loads(sys.argv[1])
        user_question = sys.argv[2]
    except (json.JSONDecodeError, IndexError) as e:
        print(json.dumps({
            'error': f'Invalid input: {str(e)}'
        }))
        sys.exit(1)
    
    # Analyze energy data
    analysis = analyze_energy_data(consumption_data, user_question)
    
    # Add chart data
    analysis['chart_data'] = generate_chart_data(consumption_data)
    
    # Output as JSON
    print(json.dumps(analysis, indent=2))


if __name__ == '__main__':
    main()
