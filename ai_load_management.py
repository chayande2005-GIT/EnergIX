#!/usr/bin/env python3
"""
Smart Load Management / Peak Shaving using Gemini API
Analyzes consumption data and provides AI-powered load management recommendations
"""

import json
import sys
import os
import requests
from datetime import datetime
import re

# Configuration
GEMINI_API_KEY = 'AIzaSyDxvFRiGX6jhR4b1UHpmCJy8IluzMrZlmg'
GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent'

def get_load_recommendations(user_data):
    """
    Get AI recommendations from Gemini for load management
    
    Args:
        user_data: Dict containing:
            - current_consumption: Current power in Watts
            - threshold: Peak consumption threshold
            - devices: List of devices with details
            - peak_rate: Peak hour electricity rate
            - normal_rate: Normal electricity rate
            - peak_hours: Peak hour range
    
    Returns:
        Dict with recommendations and analysis
    """
    
    # Check if devices list is empty
    devices = user_data.get('devices', [])
    if not devices:
        return {
            'error': 'No devices found',
            'priority_shaving_list': [],
            'estimated_savings': 0,
            'tips': [
                'Add devices to your Smart Load Management to get AI-powered recommendations',
                'Specify the power rating (in watts) for each device',
                'Set priority levels (1-5) for each device based on importance'
            ],
            'implementation_steps': [],
            'confidence_score': 0,
            'analysis': 'Cannot generate recommendations without device data.'
        }
    
    # Build the prompt
    prompt = build_prompt(user_data)
    
    # Prepare API request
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
        
        # Extract text from response
        if 'candidates' in result and len(result['candidates']) > 0:
            text_content = result['candidates'][0]['content']['parts'][0]['text']
            return parse_gemini_response(text_content, user_data)
        else:
            return {
                'error': 'Invalid response from Gemini API',
                'raw_response': result
            }
    
    except requests.exceptions.Timeout:
        return {
            'error': 'API request timed out. Please try again.'
        }
    except requests.exceptions.ConnectionError:
        return {
            'error': 'Failed to connect to API. Please check your internet connection.'
        }
    except requests.exceptions.RequestException as e:
        return {
            'error': f'API request failed: {str(e)}'
        }
    except json.JSONDecodeError as e:
        return {
            'error': f'Failed to parse API response: {str(e)}'
        }
    except Exception as e:
        return {
            'error': f'Unexpected error: {str(e)}'
        }

def build_prompt(user_data):
    """Build a detailed prompt for Gemini API"""
    
    prompt = """You are an expert energy management AI assistant. Analyze the following home energy data and provide intelligent load management recommendations to help save money during peak hours while maintaining comfort.

CURRENT ENERGY SITUATION:
- Current Power Consumption: """ + str(user_data.get('current_consumption', 0)) + """ W
- Peak Hour Threshold: """ + str(user_data.get('threshold', 5000)) + """ W
- Peak Hour Electricity Rate: ₹""" + str(user_data.get('peak_rate', 8.50)) + """/kWh
- Normal Hour Electricity Rate: ₹""" + str(user_data.get('normal_rate', 6.50)) + """/kWh
- Peak Hours: """ + str(user_data.get('peak_start_hour', 18)) + """:00 to """ + str(user_data.get('peak_end_hour', 22)) + """:00

ACTIVE DEVICES:
"""
    
    for device in user_data.get('devices', []):
        prompt += f"""- {device['device_name']} ({device['device_type']})
  - Power Rating: {device['power_rating']}W
  - Priority Level: {device['priority_level']}/5 (1=Critical, 5=Non-Essential)
  - Controllable: {'Yes' if device['is_controllable'] else 'No'}
"""
    
    prompt += """
TASK - Provide recommendations in the following format:

ANALYSIS:
[Detailed analysis of current consumption, which devices are major power consumers, and opportunities for savings]

PRIORITY_SHAVING_LIST:
[JSON formatted list of devices to reduce/disconnect, ordered by impact]
Format: {"devices_to_manage": [{"device_name": "...", "device_type": "...", "action": "reduce|disconnect", "reduction_percentage": 0-100, "reason": "..."}]}

ESTIMATED_MONTHLY_SAVINGS:
[Amount in Rupees, calculated based on your rate structure and recommendations]

PRACTICAL_TIPS:
[3-5 bullet points with practical tips to save money without affecting comfort]

IMPLEMENTATION_STEPS:
[Step-by-step guide to implement these recommendations]

Be specific with device names and provide realistic, actionable recommendations. Calculate savings based on the rate difference between peak and normal hours."""
    
    return prompt

def parse_gemini_response(text_response, user_data):
    """
    Parse the Gemini API response and extract structured data
    """
    
    result = {
        'raw_response': text_response,
        'analysis': '',
        'priority_shaving_list': [],
        'estimated_savings': 0,
        'tips': [],
        'implementation_steps': [],
        'confidence_score': 0.85
    }
    
    # Parse sections from response
    lines = text_response.split('\n')
    current_section = None
    section_content = []
    
    for line in lines:
        line = line.strip()
        
        if 'ANALYSIS:' in line:
            current_section = 'analysis'
            section_content = []
        elif 'PRIORITY_SHAVING_LIST:' in line:
            if current_section == 'analysis':
                result['analysis'] = ' '.join(section_content).strip()
            current_section = 'shaving_list'
            section_content = []
        elif 'ESTIMATED_MONTHLY_SAVINGS:' in line:
            if current_section == 'shaving_list':
                try:
                    shaving_text = ' '.join(section_content)
                    # Try to find JSON
                    json_match = re.search(r'\{.*\}', shaving_text, re.DOTALL)
                    if json_match:
                        shaving_data = json.loads(json_match.group())
                        result['priority_shaving_list'] = shaving_data.get('devices_to_manage', [])
                except:
                    pass
            current_section = 'savings'
            section_content = []
        elif 'PRACTICAL_TIPS:' in line:
            if current_section == 'savings':
                try:
                    savings_text = ' '.join(section_content).strip()
                    # Extract number
                    numbers = re.findall(r'\d+\.?\d*', savings_text)
                    if numbers:
                        result['estimated_savings'] = float(numbers[0])
                except:
                    pass
            current_section = 'tips'
            section_content = []
        elif 'IMPLEMENTATION_STEPS:' in line:
            if current_section == 'tips':
                result['tips'] = [tip.strip() for tip in section_content if tip.strip()]
            current_section = 'implementation'
            section_content = []
        elif line:
            section_content.append(line)
    
    # Get last section
    if current_section == 'implementation':
        result['implementation_steps'] = [step.strip() for step in section_content if step.strip()]
    
    return result

def calculate_peak_hour_savings(devices_to_reduce, peak_hours, rate_difference):
    """
    Calculate estimated monthly savings
    
    Args:
        devices_to_reduce: List of devices with reduction percentages
        peak_hours: Number of peak hours per day
        rate_difference: Difference between peak and normal rates
    
    Returns:
        Estimated savings in Rupees
    """
    total_power_saved = sum(
        device.get('power_rating', 0) * device.get('reduction_percentage', 0) / 100
        for device in devices_to_reduce
    )
    
    # Convert watts to kW and calculate for 30 days
    daily_savings_kwh = (total_power_saved / 1000) * peak_hours
    monthly_savings_kwh = daily_savings_kwh * 30
    
    # Calculate monetary savings
    monetary_savings = monthly_savings_kwh * rate_difference
    
    return round(monetary_savings, 2)

def main():
    """Main entry point for command-line usage"""
    
    if len(sys.argv) > 1:
        try:
            user_data = json.loads(sys.argv[1])
        except json.JSONDecodeError:
            print(json.dumps({'error': 'Invalid JSON input'}))
            sys.exit(1)
    else:
        # Example data for testing
        user_data = {
            'current_consumption': 4500,
            'threshold': 5000,
            'devices': [
                {'device_name': 'AC Unit', 'device_type': 'AC', 'power_rating': 2000, 'priority_level': 4, 'is_controllable': True},
                {'device_name': 'Refrigerator', 'device_type': 'Refrigerator', 'power_rating': 200, 'priority_level': 2, 'is_controllable': False},
                {'device_name': 'Water Heater', 'device_type': 'Geyser', 'power_rating': 3000, 'priority_level': 5, 'is_controllable': True},
                {'device_name': 'Washing Machine', 'device_type': 'Washing Machine', 'power_rating': 1500, 'priority_level': 4, 'is_controllable': True},
            ],
            'peak_rate': 8.50,
            'normal_rate': 6.50,
            'peak_start_hour': 18,
            'peak_end_hour': 22
        }
    
    # Get recommendations
    recommendations = get_load_recommendations(user_data)
    
    # Output as JSON
    print(json.dumps(recommendations, indent=2))

if __name__ == '__main__':
    main()
